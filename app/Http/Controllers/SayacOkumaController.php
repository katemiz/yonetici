<?php

namespace App\Http\Controllers;

use App\Models\Bedel;
use App\Models\Bina;
use App\Models\Kayit;
use App\Models\Okuma;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class SayacOkumaController extends Controller
{
    private function building(): Bina
    {
        return Bina::query()
            ->accessibleTo(Auth::user())
            ->findOrFail(session('bina_id'));
    }

    public function index(Request $request)
    {
        $building = $this->building();
        $meters = Bedel::query()
            ->where('bina_id', $building->id)
            ->where('tur', 'SAYAC')
            ->orderBy('title')
            ->get();
        $flatUsers = User::query()
            ->where('bina_id', $building->id)
            ->whereNotNull('flat_id')
            ->get()
            ->groupBy('flat_id');

        $activeResidents = $flatUsers->map(
            fn ($users) => $users->first(fn (User $user) => $user->is_active && $user->is_sakin)
        );
        $owners = $flatUsers->map(
            fn ($users) => $users->first(fn (User $user) => $user->is_evsahibi)
        );

        $readings = Okuma::query()
            ->where('bina_id', $building->id)
            ->whereIn('bedel_id', $meters->modelKeys())
            ->orderByDesc('okuma_tarihi')
            ->orderByDesc('id')
            ->get()
            ->groupBy(fn (Okuma $reading) => $reading->bedel_id . ':' . ($reading->flat_id ?? 'sakin-' . $reading->sakin_id));

        $flats = $building->flats()
            ->get()
            ->sortBy(fn ($flat) => $flat->door_no, SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $currentResidents = $flats->mapWithKeys(function ($flat) use ($activeResidents, $owners) {
            $resident = $activeResidents->get($flat->id) ?? $owners->get($flat->id);

            return $resident ? [$flat->id => $resident] : [];
        });

        $summaryReadings = Okuma::query()
            ->where('bina_id', $building->id)
            ->whereIn('bedel_id', $meters->modelKeys())
            ->whereNotNull('flat_id')
            ->orderByDesc('okuma_tarihi')
            ->orderByDesc('id')
            ->get()
            ->unique('flat_id')
            ->keyBy('flat_id');

        $summaryResidents = User::query()
            ->whereIn('id', $summaryReadings->pluck('sakin_id')->filter()->unique()->values())
            ->get()
            ->keyBy('id');

        $summary = $building->flats()
            ->orderBy('door_no')
            ->get()
            ->map(function ($flat) use ($summaryReadings, $summaryResidents, $currentResidents, $meters) {
                $reading = $summaryReadings->get($flat->id);
                $meter = $reading ? $meters->firstWhere('id', $reading->bedel_id) : null;
                $currentResident = $currentResidents->get($flat->id);
                $readingResident = $reading ? $summaryResidents->get($reading->sakin_id) : null;

                $currentName = $currentResident
                    ? trim($currentResident->name . ' ' . $currentResident->lastname)
                    : null;
                $readingName = $readingResident
                    ? trim($readingResident->name . ' ' . $readingResident->lastname)
                    : null;

                if ($currentName && $readingName && $currentResident->id !== $readingResident->id) {
                    $name = $currentName . ' (' . $readingName . ')';
                } else {
                    $name = $currentName ?? $readingName;
                }

                return [
                    'flat_id' => $flat->id,
                    'door_no' => $flat->door_no,
                    'name' => $name,
                    'date' => $reading?->okuma_tarihi,
                    'formatted_date' => $reading?->okuma_tarihi
                        ? Carbon::parse($reading->okuma_tarihi)->format('d.m.Y')
                        : '',
                    'value' => $reading ? (float) $reading->okuma_degeri : null,
                    'unit' => $meter?->unit,
                ];
            })
            ->sortBy(fn ($row) => $row['door_no'], SORT_NATURAL | SORT_FLAG_CASE)
            ->values()
            ->all();

        $selectedMeter = $meters->firstWhere('id', $request->integer('bedel'))?->id
            ?? $meters->firstWhere('id', $request->route('idBedel'))?->id
            ?? $meters->first()?->id;

        return Inertia::render('SayacOkuma', [
            'bina' => [
                'id' => $building->id,
                'name' => $building->name,
                'pbirimi' => $building->pbirimi,
            ],
            'meters' => $meters->map(fn (Bedel $meter) => [
                'id' => $meter->id,
                'title' => $meter->title,
                'unit' => $meter->unit,
                'rate' => (float) $meter->bedel,
                'residents' => $flats->map(function ($flat) use ($meter, $readings, $activeResidents, $owners) {
                    $activeResident = $activeResidents->get($flat->id);
                    $owner = $owners->get($flat->id);
                    $responsible = $activeResident ?? $owner;

                    $items = $readings->get($meter->id . ':' . $flat->id);
                    if ($items === null && $responsible) {
                        $items = $readings->get($meter->id . ':sakin-' . $responsible->id);
                    }
                    $items = $items ?? collect();

                    return [
                        'id' => $responsible?->id,
                        'door_no' => $flat->door_no,
                        'name' => $responsible?->name,
                        'lastname' => $responsible?->lastname,
                        'has_active_resident' => (bool) $activeResident,
                        'warning' => !$activeResident && !$owner,
                        'readings' => $items->values()->map(fn (Okuma $reading) => [
                            'id' => $reading->id,
                            'value' => (float) $reading->okuma_degeri,
                            'date' => $reading->okuma_tarihi,
                            'formatted_date' => $reading->okuma_tarihi
                                ? Carbon::parse($reading->okuma_tarihi)->format('d M Y')
                                : '',
                            'note' => $reading->note,
                            'status' => $reading->status,
                            'record_id' => (int) $reading->kayit_id,
                        ])->all(),
                    ];
                })->all(),
            ])->values()->all(),
            'summary' => $summary,
            'activeMeterId' => $selectedMeter,
            'oldInput' => [
                'bedel_id' => old('bedel_id'),
                'sakin_id' => old('sakin_id'),
                'okuma_degeri' => old('okuma_degeri'),
                'okuma_tarihi' => old('okuma_tarihi'),
                'note' => old('note'),
                'reading_id' => old('reading_id'),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $building = $this->building();
        $data = $request->validate([
            'bedel_id' => ['required', 'integer'],
            'sakin_id' => ['required', 'integer'],
            'okuma_degeri' => ['required', 'numeric', 'min:0'],
            'okuma_tarihi' => ['required', 'date'],
            'note' => ['nullable', 'string'],
        ]);

        $meter = Bedel::query()
            ->where('bina_id', $building->id)
            ->where('tur', 'SAYAC')
            ->findOrFail($data['bedel_id']);
        $resident = User::query()
            ->where('bina_id', $building->id)
            ->where('is_sakin', true)
            ->where('is_active', 1)
            ->findOrFail($data['sakin_id']);

        Okuma::create([
            'user_id' => $building->manager_id,
            'bina_id' => $building->id,
            'bedel_id' => $meter->id,
            'sakin_id' => $resident->id,
            'flat_id' => $resident->flat_id,
            'okuma_degeri' => $data['okuma_degeri'],
            'okuma_tarihi' => Carbon::parse($data['okuma_tarihi'])->toDateString(),
            'note' => $data['note'] ?? null,
            'status' => 'OKUNDU',
        ]);

        return redirect('/sayac-okuma?bedel=' . $meter->id);
    }

    public function update(Request $request, int $id)
    {
        $building = $this->building();
        $data = $request->validate([
            'okuma_degeri' => ['required', 'numeric', 'min:0'],
            'okuma_tarihi' => ['required', 'date'],
            'note' => ['nullable', 'string'],
        ]);

        $reading = Okuma::query()
            ->where('bina_id', $building->id)
            ->findOrFail($id);
        abort_unless($this->isUnchargedReading($reading), 403);

        $reading->update([
            'okuma_degeri' => $data['okuma_degeri'],
            'okuma_tarihi' => Carbon::parse($data['okuma_tarihi'])->toDateString(),
            'note' => $data['note'] ?? null,
        ]);

        return redirect('/sayac-okuma?bedel=' . $reading->bedel_id);
    }

    public function charge(int $id)
    {
        $building = $this->building();
        $reading = Okuma::query()
            ->where('bina_id', $building->id)
            ->findOrFail($id);

        abort_unless($this->isUnchargedReading($reading), 403);

        $meter = Bedel::query()
            ->where('bina_id', $building->id)
            ->where('tur', 'SAYAC')
            ->findOrFail($reading->bedel_id);

        DB::transaction(function () use ($building, $meter, $reading) {
            $reading = Okuma::query()
                ->where('bina_id', $building->id)
                ->lockForUpdate()
                ->findOrFail($reading->id);
            abort_unless($this->isUnchargedReading($reading), 403);

            $previousReading = Okuma::query()
                ->where('bina_id', $building->id)
                ->where('bedel_id', $meter->id)
                ->where('sakin_id', $reading->sakin_id)
                ->where('id', '!=', $reading->id)
                ->where(function ($query) use ($reading) {
                    $query->where('okuma_tarihi', '<', $reading->okuma_tarihi)
                        ->orWhere(function ($query) use ($reading) {
                            $query->where('okuma_tarihi', $reading->okuma_tarihi)
                                ->where('id', '<', $reading->id);
                        });
                })
                ->orderByDesc('okuma_tarihi')
                ->orderByDesc('id')
                ->first();

            $firstValue = (float) ($previousReading?->okuma_degeri ?? 0);
            $lastValue = (float) $reading->okuma_degeri;
            $amount = abs($lastValue - $firstValue) * (float) $meter->bedel;
            $record = Kayit::create([
                'user_id' => $building->manager_id,
                'bina_id' => $building->id,
                'sakin_id' => $reading->sakin_id,
                'tur' => 'alacak',
                'aciklama' => $meter->title,
                'donem' => now()->format('M Y'),
                'son_odeme' => '',
                'dokum' => json_encode([
                    'son_okuma' => $lastValue,
                    'ilk_okuma' => $firstValue,
                    'birim_bedel' => (float) $meter->bedel,
                    'unit' => $meter->unit,
                ], JSON_THROW_ON_ERROR),
                'tutar' => $amount,
                'status' => 'KAYIT',
            ]);

            $reading->update([
                'kayit_id' => $record->id,
                'status' => 'FATURALANDI',
            ]);
        });

        return redirect('/sayac-okuma?bedel=' . $meter->id);
    }

    private function isUnchargedReading(Okuma $reading): bool
    {
        return (int) $reading->kayit_id === 0 && $reading->status === 'OKUNDU';
    }
}
