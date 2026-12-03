@extends('admin.main-layout')
@section('title', 'Deleted Customers')
@section('content')

<style>
    * { margin:0; padding:0; box-sizing:border-box; font-family:'Inter',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif; }
    body { background: linear-gradient(135deg,#f5f7fa 0%,#f0f2f5 100%); min-height:100vh; }
    .main-content { padding:24px 32px; width:100%; }
    .card { background:#fff; border-radius:24px; box-shadow:0 4px 20px rgba(0,0,0,.02),0 1px 2px rgba(0,0,0,.03); overflow:hidden; border:1px solid #eef2f6; }
    .card-header { padding:24px 28px; border-bottom:1px solid #eef2f6; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; }
    .card-header h1 { font-size:24px; font-weight:700; color:#1e293b; letter-spacing:-.3px; }
    .card-header p { font-size:13px; color:#64748b; margin-top:4px; }
    .btn { padding:8px 18px; border-radius:10px; font-size:13px; font-weight:500; cursor:pointer; transition:all .2s; display:inline-flex; align-items:center; gap:8px; border:none; text-decoration:none; }
    .btn-primary { background:#2563eb; color:#fff; }
    .btn-primary:hover { background:#1d4ed8; }
    .btn-success { background:#10b981; color:#fff; }
    .btn-success:hover { background:#059669; }
    .btn-danger { background:#ef4444; color:#fff; }
    .btn-danger:hover { background:#dc2626; }
    .toolbar { display:flex; justify-content:flex-end; padding:20px 28px; border-bottom:1px solid #eef2f6; }
    .search-wrapper { position:relative; width:320px; }
    .search-wrapper input { width:100%; padding:8px 12px; border:1px solid #e2e8f0; border-radius:10px; font-size:13px; outline:none; background:#f8fafc; }
    .search-wrapper input:focus { border-color:#2563eb; background:#fff; box-shadow:0 0 0 3px rgba(37,99,235,.1); }
    .table-container { overflow-x:auto; padding:0 28px 24px; }
    table { width:100%; border-collapse:collapse; }
    th { text-align:left; padding:14px 12px; font-size:12px; font-weight:600; color:#64748b; text-transform:uppercase; letter-spacing:.5px; border-bottom:1px solid #eef2f6; }
    td { padding:16px 12px; border-bottom:1px solid #f1f5f9; font-size:14px; color:#334155; }
    tr:hover td { background:#fafcff; }
    .customer-info { display:flex; align-items:center; gap:12px; }
    .customer-avatar { width:40px; height:40px; background:linear-gradient(135deg,#94a3b8 0%,#64748b 100%); border-radius:12px; display:flex; align-items:center; justify-content:center; color:#fff; font-weight:700; font-size:16px; }
    .action-buttons { display:flex; gap:8px; }
    .pagination { display:flex; justify-content:flex-end; padding:16px 28px; border-top:1px solid #eef2f6; }
    .empty-state { text-align:center; padding:60px 20px; color:#64748b; font-size:14px; }
    @media (max-width:768px) {
        .main-content { padding:16px 20px; }
        .card-header { flex-direction:column; align-items:stretch; }
        .search-wrapper { width:100%; }
        .table-container { padding:0 16px 16px; }
        th, td { padding:12px 8px; font-size:12px; }
        .action-buttons { flex-direction:column; }
    }
</style>

<div class="main-content">
    <div class="card">
        <div class="card-header">
            <div>
                <h1>Deleted Customers</h1>
                <p>Restore customers or remove them permanently</p>
            </div>
            <a href="{{ route('admin.customers.index') }}" class="btn btn-primary">&larr; Back to Customers</a>
        </div>

        <div class="toolbar">
            <div class="search-wrapper">
                <form action="{{ route('admin.customers.trash') }}" method="GET">
                    <input type="text" name="search" placeholder="Search by name or email..." value="{{ request('search') }}">
                </form>
            </div>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th style="width:50px;">#</th>
                        <th>Customer Information</th>
                        <th>Last Plan</th>
                        <th>Joined Date</th>
                        <th>Deleted On</th>
                        <th style="width:220px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($customers as $customer)
                        <tr>
                            <td style="font-weight:600;color:#64748b;">
                                {{ $loop->iteration + ($customers->currentPage() - 1) * $customers->perPage() }}
                            </td>
                            <td>
                                <div class="customer-info">
                                    <div class="customer-avatar">{{ strtoupper(substr($customer->name, 0, 1)) }}</div>
                                    <div>
                                        <div style="font-weight:700;color:#1e293b;">{{ $customer->name }}</div>
                                        <div style="font-size:12px;color:#94a3b8;">{{ $customer->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $customer->plan->name ?? '-' }}</td>
                            <td>{{ $customer->created_at->format('d M Y') }}</td>
                            <td>
                                {{ $customer->deleted_at->format('d M Y') }}
                                <div style="font-size:11px;color:#94a3b8;">{{ $customer->deleted_at->format('h:i A') }}</div>
                            </td>
                            <td>
                                <div class="action-buttons">
                                    <button type="button" class="btn btn-success" onclick="restoreCustomer({{ $customer->id }}, '{{ addslashes($customer->name) }}')">Restore</button>
                                    <button type="button" class="btn btn-danger" onclick="forceDeleteCustomer({{ $customer->id }}, '{{ addslashes($customer->name) }}')">Delete Permanently</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="empty-state">No deleted customers found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination">
            {{ $customers->links('pagination::tailwind') }}
        </div>
    </div>
</div>

<form id="restoreForm" method="POST" style="display:none;">
    @csrf
    @method('PATCH')
</form>
<form id="forceDeleteForm" method="POST" style="display:none;">
    @csrf
    @method('DELETE')
</form>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function restoreCustomer(id, name) {
        Swal.fire({
            title: 'Restore this customer?',
            text: name + ' will be moved back to the customers list.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, restore'
        }).then((result) => {
            if (result.isConfirmed) {
                let form = document.getElementById('restoreForm');
                form.action = "{{ url('admin/customers') }}/" + id + "/restore";
                form.submit();
            }
        });
    }

    function forceDeleteCustomer(id, name) {
        Swal.fire({
            title: 'Delete permanently?',
            text: name + ' will be removed forever. This cannot be undone!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, delete forever'
        }).then((result) => {
            if (result.isConfirmed) {
                let form = document.getElementById('forceDeleteForm');
                form.action = "{{ url('admin/customers') }}/" + id + "/force-delete";
                form.submit();
            }
        });
    }
</script>

@if (session('success'))
<script>
    Swal.fire({ toast:true, position:'top-end', icon:'success', title:"{{ session('success') }}", showConfirmButton:false, timer:3000, backdrop:false });
</script>
@endif
@if (session('error'))
<script>
    Swal.fire({ toast:true, position:'top-end', icon:'error', title:"{{ session('error') }}", showConfirmButton:false, timer:3000, backdrop:false });
</script>
@endif

@endsection