<div
    x-data="{
        selected: $wire.entangle(@js($model)),
        text: '',
        open: false,
        active: -1,
        options() { return Array.from(this.$refs.list.querySelectorAll('[role=option]')) },
        move(step) {
            this.open = true;
            const options = this.options();
            if (!options.length) return;
            this.active = Math.max(0, Math.min(options.length - 1, this.active + step));
            options[this.active].scrollIntoView({ block: 'nearest' });
        },
        choose(id, label) {
            this.selected = id;
            this.text = label;
            this.$refs.input.focus();
            this.open = false;
            this.active = -1;
        }
    }"
    x-on:click.outside="open = false"
    x-on:assignment-saved.window="text = ''; open = false; active = -1"
    class="relative"
>
    <label for="assignment-{{ $model }}" class="mb-2 block text-sm font-medium text-slate-900 dark:text-slate-100">{{ $label }}</label>
    <div class="relative">
        <input
            x-ref="input"
            x-model="text"
            x-on:focus="open = true"
            x-on:input="selected = @js($general ? 'unselected' : ''); open = true; active = -1"
            x-on:input.debounce.300ms="$wire.set(@js($search), $event.target.value)"
            x-on:keydown.down.prevent="move(1)"
            x-on:keydown.up.prevent="move(-1)"
            x-on:keydown.enter="if (open) { $event.preventDefault(); options()[active]?.click() }"
            x-on:keydown.escape.stop="open = false"
            id="assignment-{{ $model }}"
            type="text"
            role="combobox"
            aria-autocomplete="list"
            aria-controls="assignment-{{ $model }}-list"
            :aria-expanded="open.toString()"
            :aria-activedescendant="open && active >= 0 ? options()[active]?.id : null"
            placeholder="{{ $placeholder }}"
            autocomplete="off"
            class="block h-10 w-full rounded-lg border border-zinc-200 bg-white py-2 ps-3 pe-10 text-base text-zinc-700 shadow-xs outline-none focus:border-blue-600 focus:ring-2 focus:ring-blue-600/15 sm:text-sm dark:border-white/10 dark:bg-slate-900 dark:text-zinc-300"
            @error($model) aria-invalid="true" @enderror
        >
        <button type="button" x-on:click="open = !open; if (open) $refs.input.focus()" tabindex="-1" aria-label="Mostrar opciones de {{ $label }}" class="absolute inset-y-0 right-0 px-3 text-slate-500">
            <flux:icon name="chevron-down" class="size-4" />
        </button>
    </div>
    <div x-cloak x-show="open" class="absolute z-20 mt-1 max-h-48 w-full overflow-auto rounded-lg border border-slate-200 bg-white py-1 text-slate-900 shadow-lg dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100">
        <div x-ref="list" id="assignment-{{ $model }}-list" role="listbox">
            @if ($general)
                <button type="button" id="assignment-{{ $model }}-general" role="option" :aria-selected="selected === ''" x-on:mousedown.prevent x-on:click="choose('', 'Acceso general')" class="block w-full px-3 py-2 text-left text-sm text-slate-900 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-blue-600 aria-selected:bg-blue-50 aria-selected:text-blue-800 dark:text-slate-100 dark:hover:bg-slate-800 dark:aria-selected:bg-blue-950 dark:aria-selected:text-blue-200" :class="{ 'bg-slate-100 dark:bg-slate-800': active === 0 }">Acceso general</button>
            @endif
            @foreach ($options as $option)
                <button type="button" wire:key="{{ $model }}-{{ $option['id'] }}" id="assignment-{{ $model }}-{{ $loop->index }}" role="option" :aria-selected="selected === @js($option['id'])" x-on:mousedown.prevent x-on:click="choose(@js($option['id']), @js($option['label']))" class="block w-full px-3 py-2 text-left text-sm text-slate-900 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-blue-600 aria-selected:bg-blue-50 aria-selected:text-blue-800 dark:text-slate-100 dark:hover:bg-slate-800 dark:aria-selected:bg-blue-950 dark:aria-selected:text-blue-200" :class="{ 'bg-slate-100 dark:bg-slate-800': active === {{ $loop->index + ($general ? 1 : 0) }} }">{{ $option['label'] }}</button>
            @endforeach
        </div>
        @if ($options->isEmpty())
            <p class="px-3 py-2 text-sm text-slate-600 dark:text-slate-400">Sin resultados.</p>
        @endif
    </div>
    <flux:error :name="$model"/>
</div>
