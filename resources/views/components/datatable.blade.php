<div class="card">
    <h5 class="card-header">{{ $title }}</h5>
    <div class="card-datatable text-nowrap px-3">
        <table class="datatables-ajax table table-hover table-striped align-middle table-sm border rounded shadow-sm"
            id="{{ $tableId ?? 'datatable' }}">
            <thead>
                {{ $thead }}
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>
