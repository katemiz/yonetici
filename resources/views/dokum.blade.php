<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <link rel="icon" type="image/svg+xml" href="{{ asset(Config::get('constants.favicon')) }}" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])


    <style>
        @page {
            size: A4 landscape;
            margin: 10mm;
        }

        .pbreak {
            page-break-after: always;
        }

        .dokum-table {
            font-size: 0.72rem;
        }

        .dokum-table th,
        .dokum-table td {
            padding: 0.25em 0.45em;
            vertical-align: top;
        }

        .dokum-table .dokum-separator {
            border-left: 2px solid #363636;
        }

        .kapak {
            padding-top: 1rem;
            padding-bottom: 0;
        }

        .kapak-image {
            margin: 0 auto;
        }

        .kapak-image img {
            display: block;
            max-height: 100mm;
            max-width: 100%;
            width: auto;
            height: auto;
            margin: 0 auto;
        }
    </style>
</head>

<body onload="window.print()">

    {{-- KAPAK SAYFASI --}}
    <div class="section pbreak kapak">

        <h1 class="title has-text-weight-light is-size-1 has-text-left">Akıllı Yönetici / Akıllı Uygulama</h1>
        <h2 class="subtitle has-text-weight-light">{{session('selected_bina')}} Gelir-Gider Durum Dökümü</h2>

        <figure class="image kapak-image has-text-centered">
            <img src="images/kapak.svg" alt="kapak sayfası resmi">
        </figure>

        <header class="my-1">
            <h1 class="title has-text-weight-light is-size-1 has-text-centered">{{$bina->name}}</h1>
            <h2 class="subtitle has-text-weight-light has-text-centered">{{$bina->address}}</h2>
        </header>

        <h2 class="title has-text-weight-light has-text-centered">{{date('d.m.Y', time())}}</h2>
        <h2 class="subtitle has-text-weight-light has-text-centered">https://yonetici.kapkara.one</h2>

    </div>


    {{-- OZET --}}
    <div class="section pbreak">

        <header class="my-6">
            <h1 class="title has-text-weight-light is-size-1">Genel Durum</h1>
            <h2 class="subtitle has-text-weight-light">{{session('selected_bina')}}</h2>
        </header>


        <div class="column has-text-centered">
            <div>
                <p class="heading">TOPLAM GELİR</p>
                <p class="title has-text-link">{{$ozet->toplam_gelir}} {{$bina->pbirimi}}</p>
            </div>
        </div>

        <div class="column has-text-centered m7-6">
            <div>
                <p class="heading">TOPLAM GİDER</p>
                <p class="title has-text-link">{{$ozet->toplam_gider}} {{$bina->pbirimi}}</p>
            </div>
        </div>

        <div class="column has-text-centered">
            <div>
                <p class="heading">BAKİYE/ELDE</p>
                <p class="title has-text-link">{{$ozet->nakit}} {{$bina->pbirimi}}</p>
            </div>
        </div>


        <nav class="level my-6 box has-background-light">

            <div class="level-item has-text-centered">
                <div>
                    <p class="heading">TOPLAM ALACAKLAR</p>
                    <p class="title">{{$ozet->toplam_alacak}} {{$bina->pbirimi}}</p>
                </div>
            </div>

            <div class="level-item has-text-centered">
                <div>
                    <p class="heading">TOPLAM BORÇLAR</p>
                    <p class="title">{{$ozet->toplam_borc}} {{$bina->pbirimi}}</p>
                </div>
            </div>

        </nav>

    </div>


    {{-- GELİRLER / GİDERLER --}}
    <div class="section">

        <header class="my-6">
            <h1 class="title has-text-weight-light is-size-1">Gelirler - Giderler</h1>
            <h2 class="subtitle has-text-weight-light">{{session('selected_bina')}}</h2>
        </header>

        @php
            $gelirlerList = $gelirler->values();
            $giderlerList = $giderler->values();
            $rowCount = max($gelirlerList->count(), $giderlerList->count());
        @endphp

        <table class="table is-fullwidth dokum-table">

            <thead>
                <tr>
                    <th colspan="4" class="has-text-centered">GELİRLER</th>
                    <th colspan="4" class="has-text-centered dokum-separator">GİDERLER</th>
                </tr>
                <tr>
                    <th>No</th>
                    <th>Bina Sakini</th>
                    <th>Açıklama</th>
                    <th class="has-text-right">Tutar</th>
                    <th class="dokum-separator">No</th>
                    <th>Açıklama</th>
                    <th class="has-text-right">Tutar</th>
                    <th>Son Ödeme Tarihi</th>
                </tr>
            </thead>

            <tbody>

                @for ($i = 0; $i < $rowCount; $i++)
                    @php
                        $gelir = $gelirlerList->get($i);
                        $gider = $giderlerList->get($i);
                    @endphp
                    <tr>
                        <td>{{ $gelir ? $i + 1 : '' }}</td>
                        <td>{{ $gelir && $gelir->sakin_id ? ($sakinler[$gelir->sakin_id] ?? '') : '' }}</td>
                        <td>{{ $gelir?->aciklama }}</td>
                        <td nowrap class="has-text-right">{{ $gelir ? number_format($gelir->tutar, 2, ',', ' ') : '' }}</td>
                        <td class="dokum-separator">{{ $gider ? $i + 1 : '' }}</td>
                        <td>{{ $gider?->aciklama }}</td>
                        <td nowrap class="has-text-right">{{ $gider ? number_format($gider->tutar, 2, ',', ' ') : '' }}</td>
                        <td>{{ $gider?->son_odeme }}</td>
                    </tr>
                @endfor

            </tbody>

        </table>

    </div>

</body>

</html>