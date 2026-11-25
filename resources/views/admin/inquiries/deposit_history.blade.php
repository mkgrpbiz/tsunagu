@extends('layouts.admin')

@section('title', '着金履歴一覧')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-xl font-semibold">着金履歴一覧</h1>
    <a href="{{ route('admin.inquiries.index') }}" class="text-sm text-blue-600 hover:underline">問い合わせ一覧へ戻る</a>
</div>

<div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50 text-gray-500 text-left">
            <tr>
                <th class="px-4 py-3 font-medium">追加日時</th>
                <th class="px-4 py-3 font-medium">カテゴリー</th>
                <th class="px-4 py-3 font-medium">案件名</th>
                <th class="px-4 py-3 font-medium">パートナー名</th>
                <th class="px-4 py-3 font-medium">名前</th>
                <th class="px-4 py-3 font-medium">着金日</th>
                <th class="px-4 py-3 font-medium">件数</th>
                <th class="px-4 py-3 font-medium">金額</th>
                <th class="px-4 py-3 font-medium">支払状況</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($contracts as $contract)
                <tr class="even:bg-gray-50 hover:bg-gray-100">
                    <td class="px-4 py-3 whitespace-nowrap">{{ $contract->created_at->format('Y-m-d H:i') }}</td>
                    <td class="px-4 py-3">{{ $contract->inquiry->project->category->name }}</td>
                    <td class="px-4 py-3 max-w-xs truncate" title="{{ $contract->inquiry->project->name }}">{{ $contract->inquiry->project->name }}</td>
                    <td class="px-4 py-3">{{ $contract->inquiry->agency->name }}</td>
                    <td class="px-4 py-3">{{ $contract->inquiry->name }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $contract->deposit_date->format('Y-m-d') }}</td>
                    <td class="px-4 py-3">{{ $contract->count }}</td>
                    <td class="px-4 py-3">¥{{ number_format($contract->deposit_amount) }}</td>
                    <td class="px-4 py-3">{{ $contract->payment_status->label() }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="px-4 py-6 text-center text-gray-400">着金履歴がありません。</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $contracts->onEachSide(1)->links() }}
</div>
@endsection
