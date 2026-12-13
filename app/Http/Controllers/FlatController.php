<?php

namespace App\Http\Controllers;

use App\Models\Bina;
use App\Models\Flat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class FlatController extends Controller
{
    public $notification = false;
    public $bina = false;
    public $flat = false;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware(function ($request, $next) {
            $this->bina = Bina::query()
                ->accessibleTo(Auth::user())
                ->findOrFail($request->id);

            return $next($request);
        });
    }

    public function form(Request $request)
    {
        $flatId = $request->route('flatid');
        if ($flatId) {
            $this->flat = $this->bina->flats()->findOrFail($flatId);
        }

        return Inertia::render('FlatForm', [
            'bina' => [
                'id' => $this->bina->id,
                'name' => $this->bina->name,
            ],
            'flat' => $this->flat ? [
                'id' => $this->flat->id,
                'door_no' => $this->flat->door_no,
                'area' => $this->flat->area,
                'no_of_rooms' => $this->flat->no_of_rooms,
            ] : null,
            'oldInput' => [
                'door_no' => old('door_no'),
                'area' => old('area'),
                'no_of_rooms' => old('no_of_rooms'),
            ],
        ]);
    }

    public function add(Request $req)
    {
        $props = $this->readFormValues($req);
        Flat::create($props);

        return redirect()->route('flats', [
            'id' => $req->id,
        ]);
    }

    public function upd(Request $req)
    {
        $props = $this->readFormValues($req);
        $this->bina->flats()->findOrFail($req->flatid)->update($props);

        return redirect()->route('flats', [
            'id' => $req->id,
        ]);
    }

    public function readFormValues($req)
    {
        $bina = Bina::query()->accessibleTo(Auth::user())->findOrFail($req->id);
        //$props['user_id'] = $bina->manager_id;
        $props['bina_id'] = $bina->id;
        $props['door_no'] = $req->input('door_no');
        $props['area'] = $req->input('area');
        $props['no_of_rooms'] = $req->input('no_of_rooms');

        return $props;
    }
}
