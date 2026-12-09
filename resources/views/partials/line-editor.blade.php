{{-- Urejevalnik vrstic (račun in ponudba). Pričakuje Alpine komponento z lines, items, pick(), pickId(), lineAmount(), fmt(). --}}
<div class="card !p-0 md:!p-5">
    <div class="hidden grid-cols-[minmax(0,1fr)_6rem_8rem_6rem_5.5rem_7.5rem_2rem] gap-3 border-b border-line pb-2 text-[.72rem] font-bold tracking-[.08em] text-muted uppercase md:grid">
        <span>Storitev</span><span>Enota</span><span class="text-right">Cena €</span><span class="text-right">Št. enot</span><span class="text-right">Popust %</span><span class="text-right">Skupaj</span><span></span>
    </div>

    <template x-for="(line, i) in lines" :key="line.key">
        <div class="grid grid-cols-2 gap-x-3 gap-y-2 border-b border-line-soft p-4 md:grid-cols-[minmax(0,1fr)_6rem_8rem_6rem_5.5rem_7.5rem_2rem] md:items-center md:px-0 md:py-2.5">
            <div class="col-span-2 flex items-center justify-between md:hidden">
                <span class="text-xs font-bold tracking-[.08em] text-muted uppercase" x-text="'Vrstica ' + (i + 1)"></span>
                <button type="button" class="flex items-center gap-1 text-sm text-muted hover:text-warn" @click="lines.splice(i, 1)"><x-icon name="trash" size="16" /> Odstrani</button>
            </div>

            <div class="col-span-2 space-y-2 md:col-span-1 md:space-y-0">
                <input type="hidden" :name="`lines[${i}][price_item_id]`" :value="line.price_item_id ?? ''">
                <select class="input md:hidden" @change="pickId(line, $event.target.value); $event.target.value = ''" aria-label="Izberi iz cenika">
                    <option value="">Izberi iz cenika …</option>
                    <template x-for="item in items" :key="item.id">
                        <option :value="item.id" x-text="item.name + ' · ' + item.unit + (item.price ? ' · ' + item.price + ' €' : '')"></option>
                    </template>
                </select>
                <label class="label md:sr-only" :for="`desc-${i}`">Storitev</label>
                <input class="input" :id="`desc-${i}`" :name="`lines[${i}][description]`" x-model="line.description" list="price-items"
                       @change="pick(line)" placeholder="Začni tipkati za cenik …" required>
                {{-- Postavke, ki je ni v ceniku, se ob shranjevanju doda v cenik (ime, enota, cena) --}}
                <input type="hidden" :name="`lines[${i}][save_to_pricelist]`" :value="line.save && !line.price_item_id ? 1 : 0">
                <label x-show="!line.price_item_id && line.description.trim() !== ''" x-cloak class="mt-1.5 inline-flex cursor-pointer items-center gap-1.5 text-xs text-muted hover:text-ink">
                    <input type="checkbox" class="h-3.5 w-3.5" x-model="line.save"> Dodaj v cenik
                </label>
            </div>

            <div>
                <label class="label md:sr-only" :for="`unit-${i}`">Enota</label>
                <input class="input" :id="`unit-${i}`" :name="`lines[${i}][unit]`" x-model="line.unit" required>
            </div>
            <div>
                <label class="label md:sr-only" :for="`price-${i}`">Cena €</label>
                <input class="input text-right" :id="`price-${i}`" :name="`lines[${i}][unit_price]`" x-model="line.unit_price" inputmode="decimal" required>
            </div>
            <div>
                <label class="label md:sr-only" :for="`qty-${i}`">Št. enot</label>
                <input class="input text-right" :id="`qty-${i}`" :name="`lines[${i}][quantity]`" x-model="line.quantity" inputmode="decimal" required>
            </div>
            <div>
                <label class="label md:sr-only" :for="`disc-${i}`">Popust %</label>
                <input class="input text-right" :id="`disc-${i}`" :name="`lines[${i}][discount]`" x-model="line.discount" inputmode="decimal">
            </div>

            <div class="col-span-2 flex items-center justify-between md:col-span-1 md:block md:text-right">
                <span class="text-sm text-muted md:hidden">Skupaj</span>
                <span class="font-bold tabular-nums md:font-normal" x-text="fmt(lineAmount(line))"></span>
            </div>
            <div class="hidden text-center md:block">
                <button type="button" class="text-muted hover:text-warn" @click="lines.splice(i, 1)" title="Odstrani vrstico" aria-label="Odstrani vrstico"><x-icon name="x" size="16" /></button>
            </div>
        </div>
    </template>

    <datalist id="price-items">
        <template x-for="item in items" :key="item.id">
            <option :value="item.name + ' · ' + item.unit" x-text="item.price ? item.price + ' €' : 'prosta cena'"></option>
        </template>
    </datalist>

    <div class="flex flex-col gap-4 p-4 md:flex-row md:items-start md:justify-between md:px-0 md:pb-0">
        <button type="button" class="btn-secondary w-full md:w-auto" @click="addLine()"><x-icon name="plus" /> Dodaj vrstico</button>

        <div class="w-full space-y-1.5 text-sm md:max-w-sm">
            <div class="flex justify-between"><span>Skupni znesek</span><span class="tabular-nums" x-text="fmt(subtotal())"></span></div>
            <div class="flex items-center justify-between gap-2">
                <label for="discount-total">Popust na celoten znesek %</label>
                <input class="input !w-24 text-right" id="discount-total" name="discount" x-model="discount" inputmode="decimal">
            </div>
            <div class="flex justify-between border-t border-line pt-2 text-lg font-extrabold"><span>Končni znesek</span><span class="tabular-nums" x-text="fmt(total())"></span></div>
        </div>
    </div>
</div>
