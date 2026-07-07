@csrf

@if ($errors->any())
<div class="bg-rose-50 text-rose-700 p-4 rounded-xl border border-rose-100 font-medium">
    <ul class="space-y-1">
        @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
    <h2 class="text-lg font-bold text-slate-900 mb-6">Client Details</h2>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <label class="block text-sm font-bold text-slate-700 mb-2">Full Name</label>
            <input type="text" name="name" value="{{ old('name', $client->name ?? '') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-700 mb-2">Email</label>
            <input type="email" name="email" value="{{ old('email', $client->email ?? '') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-700 mb-2">Phone</label>
            <input type="text" name="phone" value="{{ old('phone', $client->phone ?? '') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-700 mb-2">Company</label>
            <input type="text" name="company" value="{{ old('company', $client->company ?? '') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-700 mb-2">Status</label>
            @php $selectedStatus = old('status', $client->status ?? 'active'); @endphp
            <select name="status" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                <option value="active" {{ $selectedStatus === 'active' ? 'selected' : '' }}>Active</option>
                <option value="inactive" {{ $selectedStatus === 'inactive' ? 'selected' : '' }}>Inactive</option>
            </select>
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-700 mb-2">Country</label>
            <input type="text" name="country" value="{{ old('country', $client->country ?? '') }}" maxlength="2" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm uppercase" placeholder="US">
        </div>
    </div>
</div>

@if($mode === 'create')
<div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
    <h2 class="text-lg font-bold text-slate-900 mb-6">Login Access</h2>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div>
            <label class="block text-sm font-bold text-slate-700 mb-2">Password</label>
            <input type="password" name="password" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required autocomplete="new-password">
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-700 mb-2">Confirm Password</label>
            <input type="password" name="password_confirmation" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required autocomplete="new-password">
        </div>
    </div>
</div>
@endif

<div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
    <h2 class="text-lg font-bold text-slate-900 mb-6">Billing Address</h2>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <div class="md:col-span-2">
            <label class="block text-sm font-bold text-slate-700 mb-2">Address 1</label>
            <input type="text" name="address1" value="{{ old('address1', $client->address1 ?? '') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
        </div>

        <div class="md:col-span-2">
            <label class="block text-sm font-bold text-slate-700 mb-2">Address 2</label>
            <input type="text" name="address2" value="{{ old('address2', $client->address2 ?? '') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-700 mb-2">City</label>
            <input type="text" name="city" value="{{ old('city', $client->city ?? '') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-700 mb-2">State</label>
            <input type="text" name="state" value="{{ old('state', $client->state ?? '') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
        </div>

        <div>
            <label class="block text-sm font-bold text-slate-700 mb-2">Postal Code</label>
            <input type="text" name="postal_code" value="{{ old('postal_code', $client->postal_code ?? '') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
        </div>
    </div>
</div>

<div class="flex justify-end space-x-4">
    <a href="{{ $mode === 'edit' ? route('admin.clients.show', $client) : route('admin.clients.index') }}" class="px-6 py-3 border border-slate-300 text-slate-700 rounded-xl font-bold hover:bg-slate-50 transition-colors">Cancel</a>
    <button type="submit" class="px-6 py-3 bg-indigo-600 text-white rounded-xl font-bold shadow-md hover:bg-indigo-500 hover:shadow-lg transition-all">{{ $submitLabel }}</button>
</div>
