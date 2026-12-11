<div class="card mt-3 overflow-x-auto p-0">
    <table class="w-full min-w-[460px] text-sm">
        <thead>
            <tr class="border-b text-left text-xs text-neutral-500">
                <th class="p-2">{{ $first }}</th>
                @foreach($stat['series'] as $s)
                <th class="p-2 text-right">
                    <span class="mr-1 inline-block h-2 w-2 rounded-full" style="background: {{ $s['color'] }}"></span>{{ $s['name'] }}
                </th>
                @endforeach
                <th class="p-2 text-right">Total</th>
            </tr>
        </thead>
        <tbody class="divide-y">
            @foreach($stat['labels'] as $k => $label)
            <tr>
                <td class="p-2 font-medium">{{ $label }}</td>
                @foreach($stat['series'] as $s)
                <td class="p-2 text-right {{ $s['data'][$k] ? '' : 'text-neutral-300' }}">{{ $s['data'][$k] }}</td>
                @endforeach
                <td class="p-2 text-right font-bold">{{ $stat['totals'][$k] }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="border-t bg-neutral-50 font-bold">
                <td class="p-2">Total</td>
                @foreach($stat['series'] as $s)
                <td class="p-2 text-right">{{ array_sum($s['data']) }}</td>
                @endforeach
                <td class="p-2 text-right text-brand">{{ $stat['sum'] }}</td>
            </tr>
        </tfoot>
    </table>
</div>