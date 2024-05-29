@props(['url'])
<tr>
<td class="header">
<table style="width: 100%; text-align: center;">
    <tr>
        <td>
            <a href="{{ $url }}">
                <img src="https://developers.apexfusion.org/logo.svg" class="logo" alt="ApexFusion Logo" style="display: block; margin: 0 auto;">
                <span style="display: block;">{{ $slot }}</span>
            </a>
        </td>
    </tr>
</table>
</td>
</tr>
