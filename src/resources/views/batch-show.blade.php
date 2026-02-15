@extends('queue-control::layout')

@section('title', ($batch->name ?? 'Batch') . ' - Queue Control')

@section('content')
<div x-data="batchDetail()">
    <!-- Header -->
    <div class="mb-6 flex justify-between items-center">
        <div>
            <a href="{{ route('queue-control.batches') }}" class="text-indigo-600 hover:text-indigo-900 text-sm">
                &larr; Back to Batches
            </a>
            <h1 class="text-2xl font-bold text-gray-900 mt-2">{{ $batch->name ?? 'Batch Details' }}</h1>
            <p class="text-sm text-gray-500">{{ $batch->batch_id }}</p>
        </div>

        @if($batch->isActive())
        <button @click="cancelBatch('{{ $batch->batch_id }}')"
                class="bg-red-600 text-white px-4 py-2 rounded-md hover:bg-red-700">
            Cancel Batch
        </button>
        @endif
    </div>

    <!-- Stats -->
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-6 mb-8">
        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <dt class="text-sm font-medium text-gray-500 truncate">Total Jobs</dt>
                <dd class="mt-1 text-2xl font-semibold text-gray-900">{{ number_format($batch->total_jobs) }}</dd>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <dt class="text-sm font-medium text-gray-500 truncate">Processed</dt>
                <dd class="mt-1 text-2xl font-semibold text-green-600">{{ number_format($batch->processed_jobs) }}</dd>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <dt class="text-sm font-medium text-gray-500 truncate">Pending</dt>
                <dd class="mt-1 text-2xl font-semibold text-blue-600">{{ number_format($batch->pending_jobs) }}</dd>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <dt class="text-sm font-medium text-gray-500 truncate">Failed</dt>
                <dd class="mt-1 text-2xl font-semibold text-red-600">{{ number_format($batch->failed_jobs) }}</dd>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <dt class="text-sm font-medium text-gray-500 truncate">Cancelled</dt>
                <dd class="mt-1 text-2xl font-semibold text-yellow-600">{{ number_format($batch->cancelled_jobs) }}</dd>
            </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
            <div class="p-5">
                <dt class="text-sm font-medium text-gray-500 truncate">Progress</dt>
                <dd class="mt-1 text-2xl font-semibold text-indigo-600">{{ $batch->progress }}%</dd>
            </div>
        </div>
    </div>

    <!-- Batch Info -->
    <div class="bg-white shadow rounded-lg mb-8">
        <div class="px-4 py-5 sm:px-6 border-b border-gray-200">
            <h3 class="text-lg leading-6 font-medium text-gray-900">Batch Information</h3>
        </div>
        <div class="px-4 py-5 sm:px-6">
            <dl class="grid grid-cols-1 gap-x-4 gap-y-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm font-medium text-gray-500">Status</dt>
                    <dd class="mt-1">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                            @if($batch->status === 'completed') bg-green-100 text-green-800
                            @elseif($batch->status === 'failed') bg-red-100 text-red-800
                            @elseif($batch->status === 'cancelled') bg-yellow-100 text-yellow-800
                            @elseif($batch->status === 'processing') bg-blue-100 text-blue-800
                            @else bg-gray-100 text-gray-800
                            @endif">
                            {{ ucfirst($batch->status) }}
                        </span>
                    </dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">Job Class</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ $batch->job_class ?? '-' }}</dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">Queue</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ $batch->queue ?? 'default' }}</dd>
                </div>

                <div>
                    <dt class="text-sm font-medium text-gray-500">Created At</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ $batch->created_at->format('Y-m-d H:i:s') }}</dd>
                </div>

                @if($batch->started_at)
                <div>
                    <dt class="text-sm font-medium text-gray-500">Started At</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ $batch->started_at->format('Y-m-d H:i:s') }}</dd>
                </div>
                @endif

                @if($batch->finished_at)
                <div>
                    <dt class="text-sm font-medium text-gray-500">Finished At</dt>
                    <dd class="mt-1 text-sm text-gray-900">{{ $batch->finished_at->format('Y-m-d H:i:s') }}</dd>
                </div>
                @endif
            </dl>
        </div>
    </div>

    <!-- Jobs in Batch -->
    <div class="bg-white shadow rounded-lg overflow-hidden">
        <div class="px-4 py-5 sm:px-6 border-b border-gray-200">
            <h3 class="text-lg leading-6 font-medium text-gray-900">Jobs in Batch</h3>
        </div>
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">UUID</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Duration</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Attempts</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">When</th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse($metrics as $metric)
                <tr>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {{ Str::limit($metric->uuid, 12) ?? '-' }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full
                            @if($metric->status === 'completed') bg-green-100 text-green-800
                            @elseif($metric->status === 'failed') bg-red-100 text-red-800
                            @elseif($metric->status === 'cancelled') bg-yellow-100 text-yellow-800
                            @elseif($metric->status === 'processing') bg-blue-100 text-blue-800
                            @else bg-gray-100 text-gray-800
                            @endif">
                            {{ ucfirst($metric->status) }}
                        </span>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {{ $metric->duration_for_humans ?? '-' }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {{ $metric->attempts }}
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {{ $metric->created_at->diffForHumans() }}
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500">
                        No jobs recorded for this batch
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <div class="mt-4">
        {{ $metrics->links() }}
    </div>
</div>
@endsection

@push('scripts')
<script>
function batchDetail() {
    return {
        async cancelBatch(batchId) {
            if (!confirm('Cancel this batch? Pending jobs will not be processed.')) return;

            try {
                const response = await fetch(`{{ url(config('queue-control.route_prefix', 'api/queue-control')) }}/batches/${batchId}/cancel`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });

                const data = await response.json();
                alert(data.message);
                window.location.reload();
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }
    }
}
</script>
@endpush
