<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $document->isEstimate() ? '見積書' : '請求書' }}の編集：{{ $document->document_number }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-6 bg-green-50 border-l-4 border-green-500 p-4 text-green-700 rounded shadow-sm">{{ session('status') }}</div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('documents.update', $document) }}" class="space-y-6">
                    @csrf
                    @method('PUT')
                    @include('documents._form')

                    <div class="flex items-center justify-end space-x-3 pt-4 border-t">
                        <a href="{{ route('documents.show', $document) }}" class="px-4 py-2 bg-gray-200 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-300">キャンセル</a>
                        <button type="submit" class="px-6 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">更新する</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

