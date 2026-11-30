@extends('layouts.admin')

@section('title', '着金履歴一覧')

@section('content')
<div class="flex items-center justify-between mb-6">
    <h1 class="text-xl font-semibold">着金履歴一覧</h1>
    <a href="{{ route('admin.inquiries.index') }}" class="text-sm text-blue-600 hover:underline">問い合わせ一覧へ戻る</a>
</div>

@if (session('status'))
    <div class="mb-6 rounded-md bg-green-50 border border-green-200 text-green-800 px-4 py-3 text-sm">{{ session('status') }}</div>
@endif
@if (session('error'))
    <div class="mb-6 rounded-md bg-red-50 border border-red-200 text-red-800 px-4 py-3 text-sm">{{ session('error') }}</div>
@endif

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
                <th class="px-4 py-3 font-medium">操作</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse ($contracts as $contract)
                <tr class="even:bg-gray-50 hover:bg-gray-100 align-top">
                    <td class="px-4 py-3 whitespace-nowrap">{{ $contract->created_at->format('Y-m-d H:i') }}</td>
                    <td class="px-4 py-3">{{ $contract->inquiry->project->category->name }}</td>
                    <td class="px-4 py-3 max-w-xs truncate" title="{{ $contract->inquiry->project->name }}">{{ $contract->inquiry->project->name }}</td>
                    <td class="px-4 py-3">{{ $contract->inquiry->agency->name }}</td>
                    <td class="px-4 py-3">{{ $contract->inquiry->name }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">{{ $contract->deposit_date->format('Y-m-d') }}</td>
                    <td class="px-4 py-3">{{ $contract->count }}</td>
                    <td class="px-4 py-3">¥{{ number_format($contract->deposit_amount) }}</td>
                    <td class="px-4 py-3">{{ $contract->payment_status->label() }}</td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <button type="button" onclick="document.getElementById('tsn-deposit-edit-{{ $contract->id }}').classList.toggle('hidden')"
                                class="text-xs text-blue-600 hover:underline">編集</button>

                        @if ($contract->payment_status === \App\Enums\PaymentStatus::Paid)
                            <span class="block text-xs text-gray-400 mt-0.5">支払済みは削除不可</span>
                        @else
                            <form method="POST" action="{{ route('admin.inquiries.deposit-history.destroy', $contract) }}"
                                  onsubmit="return confirm('この着金履歴を削除します。よろしいですか？');" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-xs text-red-600 hover:underline mt-0.5 block">削除</button>
                            </form>
                        @endif
                    </td>
                </tr>
                <tr id="tsn-deposit-edit-{{ $contract->id }}" class="hidden">
                    <td colspan="10" class="p-4 bg-blue-50 border-b border-gray-200">
                        <form method="POST" action="{{ route('admin.inquiries.deposit-history.update', $contract) }}" class="flex flex-wrap gap-3 items-end text-sm">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">着金日</label>
                                <input type="date" name="deposit_date" value="{{ $contract->deposit_date->format('Y-m-d') }}" required
                                       class="rounded-md border border-gray-300 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">支払期日</label>
                                <input type="date" name="payment_due_date" value="{{ $contract->payment_due_date->format('Y-m-d') }}" required
                                       class="rounded-md border border-gray-300 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">件数</label>
                                <input type="number" name="count" min="1" value="{{ $contract->count }}"
                                       class="w-20 rounded-md border border-gray-300 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">着金金額</label>
                                <input type="number" name="deposit_amount" min="0" value="{{ $contract->deposit_amount }}" required
                                       class="w-28 rounded-md border border-gray-300 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">パートナー報酬額</label>
                                <input type="number" name="agency_reward_amount" min="0" value="{{ $contract->agency_reward_amount }}" required
                                       class="w-28 rounded-md border border-gray-300 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">支払状況</label>
                                <select name="payment_status" class="rounded-md border border-gray-300 text-sm">
                                    @foreach (\App\Enums\PaymentStatus::cases() as $status)
                                        <option value="{{ $status->value }}" @selected($contract->payment_status === $status)>{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">支払日</label>
                                <input type="date" name="paid_at" value="{{ optional($contract->paid_at)->format('Y-m-d') }}"
                                       class="rounded-md border border-gray-300 text-sm">
                            </div>
                            <button type="submit" class="text-sm font-medium rounded-md px-3 py-2 bg-blue-600 text-white">保存</button>
                            <button type="button" onclick="document.getElementById('tsn-deposit-edit-{{ $contract->id }}').classList.add('hidden')"
                                    class="text-sm font-medium rounded-md px-3 py-2 bg-gray-100 text-gray-700">キャンセル</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="px-4 py-6 text-center text-gray-400">着金履歴がありません。</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">
    {{ $contracts->onEachSide(1)->links() }}
</div>
@endsection
