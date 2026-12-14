<x-app-layout title="Edit DO" headerTitle="Edit DO: {{ $do->do_no }}">
    <div class="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
        <form method="POST" action="{{ route('dos.update', $do) }}" class="space-y-4">
            @csrf @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-semibold mb-1">Vehicle *</label>
                    <select name="vehicle_id" required class="w-full rounded-xl border-slate-300">
                        @foreach ($vehicles as $v)
                            <option value="{{ $v->id }}" {{ (int) old('vehicle_id', $do->vehicle_id) === $v->id ? 'selected' : '' }}>
                                {{ $v->code }} — {{ $v->number }} ({{ $v->tyre }}T)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Fleet Owner (गाड़ी मालिक)</label>
                    <select name="owner_id" class="w-full rounded-xl border-slate-300">
                        <option value="">-- Unassigned --</option>
                        @foreach ($owners as $o)
                            <option value="{{ $o->id }}" {{ (int) old('owner_id', $do->owner_id) === $o->id ? 'selected' : '' }}>
                                {{ $o->name }}{{ $o->mobile ? " ({$o->mobile})" : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">DO Date *</label>
                    <input type="date" name="do_date" value="{{ old('do_date', $do->do_date->toDateString()) }}" required class="w-full rounded-xl border-slate-300" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">DO Time *</label>
                    <input type="time" name="do_time" value="{{ old('do_time', substr((string)$do->do_time, 0, 5)) }}" required class="w-full rounded-xl border-slate-300" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Amount (₹) *</label>
                    <input type="number" step="0.01" name="amount" value="{{ old('amount', $do->amount) }}"
                           {{ auth()->user()->can('do.override_amount') ? '' : 'readonly' }}
                           class="w-full rounded-xl border-slate-300" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Payment Mode *</label>
                    <select name="payment_mode" class="w-full rounded-xl border-slate-300">
                        <option value="cash" {{ old('payment_mode', $do->payment_mode->value) === 'cash' ? 'selected' : '' }}>Cash</option>
                        <option value="credit" {{ old('payment_mode', $do->payment_mode->value) === 'credit' ? 'selected' : '' }}>Credit</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Cash Received (₹)</label>
                    <input type="number" step="0.01" name="received_amount" value="{{ old('received_amount', $do->received_amount) }}" class="w-full rounded-xl border-slate-300" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Loading Place</label>
                    <input type="text" name="loading_place" value="{{ old('loading_place', $do->loading_place) }}" class="w-full rounded-xl border-slate-300" />
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">Party Name</label>
                    <input type="text" name="party_name" value="{{ old('party_name', $do->party_name) }}" class="w-full rounded-xl border-slate-300" />
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold mb-1">Note</label>
                    <input type="text" name="note" value="{{ old('note', $do->note) }}" class="w-full rounded-xl border-slate-300" />
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <a href="{{ route('dos.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold">{{ __('app.cancel') }}</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 text-white text-sm font-bold shadow">Update & Recalculate</button>
            </div>
        </form>
    </div>
</x-app-layout>
