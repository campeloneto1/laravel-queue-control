@extends('queue-control::layout')

@section('title', 'Batches - Queue Control')

@section('content')
<div>
    <div class="mb-6 flex justify-between items-center">
        <h1 class="text-2xl font-bold text-gray-900">Batches</h1>
    </div>

    <!-- Filters -->
    <div class="bg-white shadow rounded-lg mb-6 p-4">
        <form method="GET" class="flex gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Status</label>
                <select name="status" class="mt-1 block rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">All</option>
                    <option value="pending" {{ ($filters['status'] ?? '') === 'pending' ? 'selected' : '' }}>Pending</option>
                    <option value="processing" {{ ($filters['status'] ?? '') === 'processing' ? 'selected' : '' }}>Processing</option>
                    <option value="completed" {{ ($filters['status'] ?? '') === 'completed' ? 'selected' : '' }}>Completed</option>
                    <option value="failed" {{ ($filters['status'] ?? '') === 'failed' ? 'selected' : '' }}>Failed</option>
                    <option value="cancelled" {{ ($filters['status'] ?? '') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                    <option value="partial" {{ ($filters['status'] ?? '') === 'partial' ? 'selected' : '' }}>Partial</option>
                </select>
            </div>

            <div class="flex items-end">
                <label class="flex items-center">
                    <input type="checkbox" name="active_only" value="1"
                           {{ ($filters['active_only'] ?? false) ? 'checked' : '' }}
                           class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <span class="ml-2 text-sm text-gray-600">Active only</span>
                </label>
            </div>

            <div class="flex items-end">
                <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-md hover:bg-indigo-700">
                    Filter
                </button>
            </div>
        </form>
    </div>

    <!-- Batches Table -->
    <div class="bg-white shadow rounded-lg overflow-hidden">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Batch</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Job Class</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Progress</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Created</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($batches as $batch)
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <a href="{{ route('queue-control.batches.show', $batch->batch_id) }}"
                           class="text-indigo-600 hover:text-indigo-900 font-medium">
                            {{ $batch->name ?? Str::limit($batch->batch_id, 8) }}
                        </a>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500" title="{{ $batch->job_class }}">
                        {{ $batch->job_class ? class_basename($batch->job_class) : '-' }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center">
                            <div class="w-24 bg-gray-200 rounded-full h-2.5 mr-2">
                                <div class="h-2.5 rounded-full
                                    @if($batch->status === 'completed') bg-green-600
                                    @elseif($batch->status === 'failed') bg-red-600
                                    @elseif($batch->status === 'cancelled') bg-yellow-600
                                    @else bg-indigo-600
                                    @endif"
                                    style="width: {{ $batch->progress }}%"></div>
                            </div>
                            <span class="text-sm text-gray-500">{{ $batch->progress }}%</span>
                        </div>
                        <span class="text-xs text-gray-400">
                            {{ $batch->processed_jobs }}/{{ $batch->total_jobs }} jobs
                            @if($batch->failed_jobs > 0)
                            <span class="text-red-500">({{ $batch->failed_jobs }} failed)</span>
                            @endif
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                            @if($batch->status === 'completed') bg-green-100 text-green-800
                            @elseif($batch->status === 'failed') bg-red-100 text-red-800
                            @elseif($batch->status === 'cancelled') bg-yellow-100 text-yellow-800
                            @elseif($batch->status === 'processing') bg-blue-100 text-blue-800
                            @elseif($batch->status === 'partial') bg-orange-100 text-orange-800
                            @else bg-gray-100 text-gray-800
                            @endif">
                            {{ ucfirst($batch->status) }}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {{ $batch->created_at->diffForHumans() }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">
                        No batches found
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4">
        {{ $batches->withQueryString()->links() }}
    </div>
</div>
@endsection
