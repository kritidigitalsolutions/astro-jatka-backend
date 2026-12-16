@php
    $avakhada = $KundaliReport['planet']['response']['avakhada'] ?? [];
@endphp
@if (!empty($avakhada))
<div class="col-12 mt-2">
    <div class="table-theme overflow-visible mb-3 shadow-pink rounded-10-top">
        <div class="bg-pink color-red text-center font-weight-semi-bold py-1 px-3 rounded-10-top">
            Avakhada Details
        </div>
        <div class="row no-gutters">
            <div class="col-12 col-md-6">
                <table class="table table-bordered border-pink font-14 mb-0 w-100">
                    <tbody>
                        <tr>
                            <td class="font-weight-semi-bold">Varna</td>
                            <td>{{ $avakhada['varna'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-semi-bold">Vashya</td>
                            <td>{{ $avakhada['vashya'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-semi-bold">Yoni</td>
                            <td>{{ $avakhada['yoni'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-semi-bold">Gan</td>
                            <td>{{ $avakhada['gan'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-semi-bold">Nadi</td>
                            <td>{{ $avakhada['nadi'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-semi-bold">Sign (Rasi)</td>
                            <td>{{ $avakhada['sign'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-semi-bold">Sign Lord</td>
                            <td>{{ $avakhada['sign_lord'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-semi-bold">Nakshatra</td>
                            <td>{{ $avakhada['nakshatra'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-semi-bold">Nakshatra Lord</td>
                            <td>{{ $avakhada['nakshatra_lord'] ?? '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="col-12 col-md-6">
                <table class="table table-bordered border-pink font-14 mb-0 w-100">
                    <tbody>
                        <tr>
                            <td class="font-weight-semi-bold">Charan (Pada)</td>
                            <td>{{ $avakhada['charan'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-semi-bold">Yog</td>
                            <td>{{ $avakhada['yog'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-semi-bold">Karan</td>
                            <td>{{ $avakhada['karan'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-semi-bold">Tithi</td>
                            <td>{{ $avakhada['tithi'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-semi-bold">Yunja</td>
                            <td>{{ $avakhada['yunja'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-semi-bold">Tatva</td>
                            <td>{{ $avakhada['tatva'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-semi-bold">Name Alphabet</td>
                            <td>{{ $avakhada['name_alphabet'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-semi-bold">Paya</td>
                            <td>{{ $avakhada['paya'] ?? '-' }}</td>
                        </tr>
                        <tr>
                            <td class="font-weight-semi-bold">Ascendant / Lord</td>
                            <td>{{ $avakhada['ascendant'] ?? '-' }} / {{ $avakhada['ascendant_lord'] ?? '-' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endif
