import Alpine from 'alpinejs';

window.Alpine = Alpine;

const latinizeDigits = (value) => value.replace(/[۰-۹٠-٩]/g, (digit) => {
    const code = digit.charCodeAt(0);
    return String(code >= 0x06f0 && code <= 0x06f9 ? code - 0x06f0 : code - 0x0660);
});

const jalaliFormatter = (timeZone) => new Intl.DateTimeFormat('en-US-u-ca-persian-nu-latn', {
    calendar: 'persian', year: 'numeric', month: 'numeric', day: 'numeric', timeZone,
});

const calendarParts = (date, formatter) => Object.fromEntries(
    formatter.formatToParts(date).filter((part) => part.type !== 'literal').map(({ type, value }) => [type, Number(value)]),
);

const gregorianToJalali = (isoDate, formatter) => {
    const date = new Date(`${isoDate}T00:00:00Z`);
    if (Number.isNaN(date.getTime())) return '';
    const { year, month, day } = calendarParts(date, formatter);
    return `${year}/${String(month).padStart(2, '0')}/${String(day).padStart(2, '0')}`;
};

const jalaliToGregorian = (value, formatter) => {
    const match = latinizeDigits(value.trim()).match(/^(\d{3,4})[./-](\d{1,2})[./-](\d{1,2})$/);
    if (!match) return null;
    const [, yearText, monthText, dayText] = match;
    const target = { year: Number(yearText), month: Number(monthText), day: Number(dayText) };
    if (target.month < 1 || target.month > 12 || target.day < 1 || target.day > 31) return null;

    const start = Date.UTC(target.year + 621, 0, 1);
    const end = Date.UTC(target.year + 623, 0, 1);
    for (let timestamp = start; timestamp < end; timestamp += 86400000) {
        const date = new Date(timestamp);
        const parts = calendarParts(date, formatter);
        if (parts.year === target.year && parts.month === target.month && parts.day === target.day) {
            return date.toISOString().slice(0, 10);
        }
    }
    return null;
};

Alpine.data('jalaliDateLabel', (initialGregorian, timeZone) => ({
    label: initialGregorian ?? '',
    init() {
        if (!this.label) return;
        try {
            this.label = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {
                year: 'numeric', month: '2-digit', day: '2-digit', timeZone,
            }).format(new Date(`${this.label}T00:00:00Z`));
        } catch {
            // Keep the Gregorian fallback when the browser lacks Persian-calendar support.
        }
    },
}));

Alpine.data('jalaliDateInput', (initialGregorian, timeZone) => ({
    jalali: '',
    gregorian: initialGregorian ?? '',
    error: '',
    formatter: null,
    init() {
        try {
            this.formatter = jalaliFormatter(timeZone);
            this.jalali = this.gregorian ? gregorianToJalali(this.gregorian, this.formatter) : '';
        } catch {
            this.error = 'مرورگر از تقویم شمسی پشتیبانی نمی‌کند.';
        }
    },
    convert(event) {
        const input = event?.target?.value ?? this.jalali;
        this.gregorian = '';
        this.error = '';
        if (!input.trim()) {
            this.$refs.jalaliDate?.setCustomValidity('');
            return;
        }
        try {
            this.gregorian = jalaliToGregorian(input, this.formatter) ?? '';
        } catch {
            this.gregorian = '';
        }
        if (!this.gregorian) this.error = 'تاریخ شمسی معتبر وارد کنید (مثلاً ۱۴۰۵/۰۱/۰۱).';
        this.$refs.jalaliDate?.setCustomValidity(this.error);
    },
}));

Alpine.data('serviceCatalogFilter', () => ({
    query: '',
    matches(element) {
        const query = this.query.trim().toLocaleLowerCase();
        return query === '' || (element.dataset.search ?? '').toLocaleLowerCase().includes(query);
    }
}));

Alpine.data('clientPicker', (searchUrl, initial = null) => ({
    query: initial ? [initial.label, initial.mobile].filter(Boolean).join(' · ') : '',
    clientId: initial?.id ?? '',
    results: [],
    loading: false,
    error: '',
    timer: null,
    search() {
        window.clearTimeout(this.timer);
        this.clientId = '';
        this.error = '';
        const term = this.query.trim();
        if (term.length < 2) {
            this.results = [];
            this.loading = false;
            return;
        }
        this.loading = true;
        this.timer = window.setTimeout(async () => {
            try {
                const response = await fetch(`${searchUrl}?q=${encodeURIComponent(term)}`, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (!response.ok) throw new Error('search-failed');
                const payload = await response.json();
                this.results = payload.data ?? [];
            } catch {
                this.results = [];
                this.error = 'جست‌وجوی مراجع انجام نشد؛ دوباره تلاش کنید.';
            } finally {
                this.loading = false;
            }
        }, 250);
    },
    choose(client) {
        this.clientId = client.id;
        this.query = [client.label, client.mobile].filter(Boolean).join(' · ');
        this.results = [];
        this.error = '';
    },
}));

Alpine.data('invoiceItems', (initial = []) => ({
    items: Array.isArray(initial) && initial.length ? initial : [{ description: '', quantity: '1', unit_price: '' }],
    add() {
        if (this.items.length < 30) this.items.push({ description: '', quantity: '1', unit_price: '' });
    },
    remove(index) {
        if (this.items.length > 1) this.items.splice(index, 1);
    },
}));

Alpine.start();
