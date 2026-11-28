@php
    $sum_note = 0;
@endphp

<table border="1">
    <tr>
        <th>N° de note</th>
        <th>Note</th>
    </tr>
    @foreach ($notes as $i => $note)
        @php
            $sum_note += $note;
        @endphp
        <tr>
            <td>{{ $i + 1 }}</td>
            <td>{{ $note }}</td>
        </tr>
    @endforeach

    @php
        $moyenne = $sum_note / count($notes);
    @endphp

    <tr>
        <th>Moyenne</th>
        <td>{{ $moyenne }}</td>
    </tr>
    <tr>
        <th>Mention</th>
        <td>
            @switch($moyenne)
                @case($moyenne >= 16)
                    Très bien
                    @break
                @case($moyenne >= 14)
                    Bien
                    @break
                @case($moyenne >= 12)
                    Assez bien
                    @break
                @case($moyenne >= 10)
                    Passable
                    @break
                @default
                    Refusé
            @endswitch
        </td>
    </tr>
</table>