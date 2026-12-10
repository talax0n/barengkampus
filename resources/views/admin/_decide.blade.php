<form method="POST" action="{{ $action }}" x-data="{ reject: false }" class="flex flex-wrap items-center gap-2">
    @csrf
    <input type="hidden" name="decision" :value="reject ? 'rejected' : 'approved'">
    <input x-show="reject" x-cloak type="text" name="admin_note" placeholder="Reason" class="input w-48 py-1.5">
    <button x-show="! reject" class="btn-primary py-1.5">Approve</button>
    <button x-show="! reject" type="button" @click="reject = true" class="btn-danger py-1.5">Reject</button>
    <button x-show="reject" x-cloak class="btn-danger py-1.5">Confirm reject</button>
</form>
