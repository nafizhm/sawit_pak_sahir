        @php
            $labels = \App\Http\Controllers\MasterController::FIELD_LABELS;
        @endphp
        @foreach ($fields as $field)
            @php
                $type = match ($field) {
                    'starts_on', 'ends_on' => 'date',
                    'planting_year', 'area', 'plant_count', 'reference_price' => 'number',
                    'phone' => 'tel',
                    default => 'text',
                };
                $current = $type === 'date' ? $item->{$field}?->toDateString() : $item->{$field};
                $value = old($field, $field === 'active' ? (int) ($current ?? true) : ($current ?? ''));
                $optional = in_array($field, ['notes', 'address', 'ends_on', 'supervisor_id', 'plant_count'], true) || ($master === 'pembeli' && $field === 'phone');
            @endphp
            <div class="form-field {{ $field === 'notes' ? 'full' : '' }}">
                <label for="{{ $field }}">{{ $master === 'lahan' && $field === 'name' ? 'Nama Lokasi' : $labels[$field] }} @if($optional)<span class="muted label-note">(opsional)</span>@endif</label>
                @if ($master === 'penugasan' && $item->exists && in_array($field, ['plot_id', 'worker_id'], true))
                    <input id="{{ $field }}" value="{{ $options[$field][$current] }}" readonly>
                @elseif (isset($options[$field]) || $field === 'active')
                    <select id="{{ $field }}" name="{{ $field }}" @required(!$optional) @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                        @if ($field !== 'active')<option value="">Pilih {{ strtolower($labels[$field]) }}</option>@endif
                        @foreach ($options[$field] ?? [1 => 'Aktif', 0 => 'Nonaktif'] as $id => $option)
                            <option value="{{ $id }}" @selected((string) $value === (string) $id)>{{ $option }}</option>
                        @endforeach
                    </select>
                @elseif ($field === 'reference_price')
                    <input id="{{ $field }}" name="{{ $field }}" type="text" inputmode="numeric" data-rupiah-input
                        value="{{ $value === '' ? '' : number_format((int) $value, 0, ',', '.') }}" maxlength="11" required
                        @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                @elseif ($field === 'notes')
                    <textarea id="{{ $field }}" name="{{ $field }}" rows="4" maxlength="2000" @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>{{ $value }}</textarea>
                @else
                    <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" value="{{ $value }}"
                        @required(!$optional)
                        @if($field === 'area') min="0.01" step="0.01" @endif
                        @if($field === 'plant_count') min="0" max="10000000" step="1" @endif
                        @if($field === 'reference_price') min="0" max="999999999" step="1" @endif
                        @if($field === 'planting_year') min="1900" max="{{ now()->year }}" step="1" @endif
                        @if(in_array($type, ['text', 'tel'], true)) maxlength="{{ match ($field) { 'code' => 40, 'phone' => 24, default => 255 } }}" @endif
                        @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                @endif
                @error($field)<p class="field-error" id="{{ $field }}-error" role="alert">{{ $message }}</p>@enderror
            </div>
        @endforeach
