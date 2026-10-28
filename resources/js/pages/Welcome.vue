<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type Sample = {
    id: number;
    title: string;
    category: string;
    schema_name: string;
    source_text: string;
};

type Schema = {
    label: string;
    description: string;
    fields: Record<string, string>;
};

type Extraction = {
    job: {
        id: number;
        schema_name: string;
        status: string;
        created_at: string;
    };
    result: {
        payload: Record<string, unknown> | null;
        valid: boolean;
        errors: string[];
    };
};

const props = defineProps<{
    samples: Sample[];
    recentJobs: Array<{
        id: number;
        schema_name: string;
        status: string;
        created_at: string;
        result: { valid: boolean } | null;
    }>;
    schemas: Record<string, Schema>;
    provider: string;
}>();

const firstSample = props.samples[0];
const sourceText = ref(firstSample?.source_text ?? '');
const schemaName = ref(firstSample?.schema_name ?? 'refund_request');
const extraction = ref<Extraction | null>(null);
const isLoading = ref(false);
const requestError = ref('');
const copied = ref(false);

const selectedSchema = computed(() => props.schemas[schemaName.value]);
const preview = computed(() => {
    if (!extraction.value) return '';

    return JSON.stringify(extraction.value.result.payload, null, 2);
});

function selectSample(sample: Sample) {
    sourceText.value = sample.source_text;
    schemaName.value = sample.schema_name;
    extraction.value = null;
    requestError.value = '';
}

async function runExtraction() {
    isLoading.value = true;
    requestError.value = '';
    extraction.value = null;

    try {
        const csrfToken = document.querySelector<HTMLMetaElement>(
            'meta[name="csrf-token"]',
        )?.content;
        const response = await fetch('/extract', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
            },
            body: JSON.stringify({
                source_text: sourceText.value,
                schema_name: schemaName.value,
            }),
        });
        const data = await response.json();

        if (!response.ok) {
            requestError.value =
                data.errors?.source_text?.[0] ??
                data.errors?.schema_name?.[0] ??
                data.message ??
                'The extraction could not be completed. Please try again.';

            return;
        }

        extraction.value = data as Extraction;
    } catch {
        requestError.value =
            'The desk could not reach the server. Check your connection and try again.';
    } finally {
        isLoading.value = false;
    }
}

async function copyResult() {
    if (!extraction.value) return;

    await navigator.clipboard.writeText(preview.value);
    copied.value = true;
    window.setTimeout(() => (copied.value = false), 1600);
}

function prettySchemaName(name: string) {
    return props.schemas[name]?.label ?? name.replaceAll('_', ' ');
}
</script>

<template>
    <Head title="Extraction desk" />

    <div class="desk-shell min-h-screen bg-[#f5f7fa] text-slate-900">
        <aside
            class="desk-sidebar fixed inset-y-0 left-0 z-20 hidden w-[248px] flex-col border-r border-slate-200/80 bg-white lg:flex"
        >
            <a
                href="/"
                class="flex h-[76px] items-center gap-3 border-b border-slate-100 px-6"
            >
                <span
                    class="brand-mark grid size-9 place-items-center rounded-xl bg-indigo-600 text-white shadow-md shadow-indigo-200"
                >
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        class="size-5"
                        aria-hidden="true"
                    >
                        <path
                            d="M6.5 4.75h7l4 4v10.5H6.5V4.75Z"
                            stroke="currentColor"
                            stroke-width="1.6"
                            stroke-linejoin="round"
                        />
                        <path
                            d="M13.5 4.75v4h4M9 12h6M9 15.5h6"
                            stroke="currentColor"
                            stroke-width="1.6"
                            stroke-linecap="round"
                        />
                    </svg>
                </span>
                <span class="leading-tight">
                    <span
                        class="block text-sm font-bold tracking-tight text-slate-900"
                        >Harbor Desk</span
                    >
                    <span
                        class="mt-1 block text-[10px] font-semibold tracking-[0.16em] text-slate-400 uppercase"
                        >Support workspace</span
                    >
                </span>
            </a>

            <div class="px-4 pt-7">
                <p
                    class="px-3 text-[10px] font-bold tracking-[0.16em] text-slate-400 uppercase"
                >
                    Workspace
                </p>
                <a
                    href="#extractor"
                    class="mt-3 flex items-center gap-3 rounded-lg bg-indigo-50 px-3 py-2.5 text-sm font-semibold text-indigo-700"
                >
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        class="size-[18px]"
                        aria-hidden="true"
                    >
                        <path
                            d="M5 5h14v14H5zM8.5 9h7M8.5 12h7M8.5 15h4"
                            stroke="currentColor"
                            stroke-width="1.6"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                    Extraction desk
                    <span class="ml-auto size-1.5 rounded-full bg-indigo-500" />
                </a>
                <a
                    href="#schema"
                    class="mt-1 flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-500 transition hover:bg-slate-50 hover:text-slate-800"
                >
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        class="size-[18px]"
                        aria-hidden="true"
                    >
                        <path
                            d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"
                            stroke="currentColor"
                            stroke-width="1.6"
                            stroke-linejoin="round"
                        />
                        <path
                            d="m4.5 7.75 7.5 4.5 7.5-4.5M12 12.5V21"
                            stroke="currentColor"
                            stroke-width="1.6"
                            stroke-linejoin="round"
                        />
                    </svg>
                    Schema library
                </a>
                <a
                    href="#activity"
                    class="mt-1 flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-slate-500 transition hover:bg-slate-50 hover:text-slate-800"
                >
                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        class="size-[18px]"
                        aria-hidden="true"
                    >
                        <path
                            d="M4 12a8 8 0 1 0 2.35-5.65L4 8.5M4 4v4.5h4.5M12 7v5l3.5 2"
                            stroke="currentColor"
                            stroke-width="1.6"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                        />
                    </svg>
                    Recent activity
                </a>
            </div>

            <div class="mt-auto border-t border-slate-100 p-5">
                <div class="rounded-xl bg-slate-50 p-3.5">
                    <div class="flex items-center gap-2">
                        <span class="relative flex size-2">
                            <span
                                class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-40"
                            />
                            <span
                                class="relative inline-flex size-2 rounded-full bg-emerald-500"
                            />
                        </span>
                        <span class="text-xs font-semibold text-slate-700"
                            >System operational</span
                        >
                    </div>
                    <p class="mt-2 text-[11px] leading-relaxed text-slate-500">
                        Your extraction pipeline is ready for a new ticket.
                    </p>
                </div>
                <div
                    class="mt-4 flex items-center gap-2 px-1 text-[11px] text-slate-400"
                >
                    <span class="font-semibold text-slate-500"
                        >JSON Extract Desk</span
                    >
                    <span>·</span>
                    <span>v1.0</span>
                </div>
            </div>
        </aside>

        <div class="lg:pl-[248px]">
            <header
                class="flex h-[76px] items-center justify-between border-b border-slate-200/80 bg-white/90 px-5 backdrop-blur sm:px-8"
            >
                <div class="flex items-center gap-2 text-xs text-slate-400">
                    <span class="font-medium text-slate-500">Workspace</span>
                    <span>/</span>
                    <span class="font-semibold text-slate-700"
                        >Extraction desk</span
                    >
                </div>
                <div class="flex items-center gap-3">
                    <span
                        class="hidden items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-[11px] font-semibold text-slate-600 sm:flex"
                    >
                        <span
                            class="size-1.5 rounded-full"
                            :class="
                                provider === 'Gemini'
                                    ? 'bg-indigo-500'
                                    : 'bg-amber-500'
                            "
                        />
                        {{ provider }} mode
                    </span>
                    <span
                        class="grid size-9 place-items-center rounded-full bg-[#dce8f4] text-xs font-bold text-[#46617d]"
                        >HD</span
                    >
                </div>
            </header>

            <main
                id="extractor"
                class="mx-auto max-w-[1420px] px-5 pt-8 pb-12 sm:px-8 lg:px-10 lg:pt-10"
            >
                <div
                    class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end"
                >
                    <div>
                        <p
                            class="flex items-center gap-2 text-[11px] font-bold tracking-[0.17em] text-indigo-600 uppercase"
                        >
                            <span class="size-1.5 rounded-full bg-indigo-500" />
                            Support operations · AI extraction
                        </p>
                        <h1
                            class="mt-3 text-[28px] font-semibold tracking-[-0.04em] text-slate-900 sm:text-[34px]"
                        >
                            Make every message structured.
                        </h1>
                        <p
                            class="mt-2 max-w-2xl text-sm leading-6 text-slate-500"
                        >
                            Turn unstructured support tickets into validated,
                            ready-to-use JSON in seconds.
                        </p>
                    </div>
                    <div
                        class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-500 shadow-sm shadow-slate-200/40"
                    >
                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            class="size-4 text-indigo-500"
                            aria-hidden="true"
                        >
                            <path
                                d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3ZM19 16l.8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8L19 16Z"
                                stroke="currentColor"
                                stroke-width="1.5"
                                stroke-linejoin="round"
                            />
                        </svg>
                        <span
                            ><strong class="font-semibold text-slate-700"
                                >12s</strong
                            >
                            max model timeout</span
                        >
                    </div>
                </div>

                <div
                    class="mt-8 grid gap-5 xl:grid-cols-[minmax(0,1.03fr)_minmax(0,.97fr)]"
                >
                    <section
                        class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_2px_10px_rgba(15,23,42,0.025)]"
                    >
                        <div
                            class="flex items-start justify-between border-b border-slate-100 px-5 py-5 sm:px-6"
                        >
                            <div class="flex gap-3">
                                <span
                                    class="grid size-9 shrink-0 place-items-center rounded-xl bg-[#eff4ff] text-indigo-600"
                                >
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        class="size-[18px]"
                                        aria-hidden="true"
                                    >
                                        <path
                                            d="M7 4h7l4 4v12H7V4Z"
                                            stroke="currentColor"
                                            stroke-width="1.6"
                                            stroke-linejoin="round"
                                        />
                                        <path
                                            d="M14 4v4h4M10 12h5M10 15h5"
                                            stroke="currentColor"
                                            stroke-width="1.6"
                                            stroke-linecap="round"
                                        />
                                    </svg>
                                </span>
                                <div>
                                    <h2
                                        class="text-sm font-semibold text-slate-800"
                                    >
                                        Source message
                                    </h2>
                                    <p class="mt-1 text-xs text-slate-400">
                                        Paste a ticket or start with a Harbor
                                        Desk sample.
                                    </p>
                                </div>
                            </div>
                            <span
                                class="rounded-md bg-slate-100 px-2 py-1 text-[10px] font-semibold tracking-wide text-slate-500 uppercase"
                                >Step 01</span
                            >
                        </div>

                        <div class="px-5 py-5 sm:px-6 sm:py-6">
                            <label
                                for="output-schema"
                                class="mb-2 block text-xs font-semibold text-slate-700"
                                >Output schema</label
                            >
                            <div class="relative">
                                <select
                                    id="output-schema"
                                    v-model="schemaName"
                                    class="w-full appearance-none rounded-lg border border-slate-200 bg-white px-3.5 py-3 pr-10 text-sm font-medium text-slate-700 transition outline-none focus:border-indigo-400 focus:ring-4 focus:ring-indigo-100"
                                >
                                    <option
                                        v-for="(schema, key) in schemas"
                                        :key="key"
                                        :value="key"
                                    >
                                        {{ schema.label }}
                                    </option>
                                </select>
                                <svg
                                    viewBox="0 0 20 20"
                                    fill="none"
                                    class="pointer-events-none absolute top-1/2 right-3.5 size-4 -translate-y-1/2 text-slate-400"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="m5 7.5 5 5 5-5"
                                        stroke="currentColor"
                                        stroke-width="1.6"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                            </div>
                            <p class="mt-2 text-[11px] text-slate-400">
                                {{ selectedSchema.description }}
                            </p>

                            <div class="mt-5 flex items-center justify-between">
                                <label
                                    for="source-text"
                                    class="text-xs font-semibold text-slate-700"
                                    >Ticket content</label
                                >
                                <span
                                    class="font-mono text-[10px] text-slate-400"
                                    >{{ sourceText.length.toLocaleString() }} /
                                    12,000</span
                                >
                            </div>
                            <textarea
                                id="source-text"
                                v-model="sourceText"
                                rows="8"
                                maxlength="12000"
                                placeholder="Paste a support email or ticket here…"
                                class="mt-2.5 w-full resize-y rounded-lg border border-slate-200 bg-[#fcfdff] px-3.5 py-3 text-[13px] leading-[1.75] text-slate-700 transition outline-none placeholder:text-slate-400 focus:border-indigo-400 focus:bg-white focus:ring-4 focus:ring-indigo-100"
                            ></textarea>

                            <div
                                v-if="requestError"
                                role="alert"
                                class="mt-3 flex items-start gap-2 rounded-lg border border-rose-100 bg-rose-50 px-3 py-2.5 text-xs leading-5 text-rose-700"
                            >
                                <svg
                                    viewBox="0 0 20 20"
                                    fill="none"
                                    class="mt-0.5 size-4 shrink-0"
                                    aria-hidden="true"
                                >
                                    <circle
                                        cx="10"
                                        cy="10"
                                        r="7.5"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                    />
                                    <path
                                        d="M10 6.5v4M10 13.5h.01"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        stroke-linecap="round"
                                    />
                                </svg>
                                {{ requestError }}
                            </div>

                            <button
                                type="button"
                                :disabled="
                                    isLoading || sourceText.trim().length < 12
                                "
                                @click="runExtraction"
                                class="mt-4 flex w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-3 text-sm font-semibold text-white shadow-sm shadow-indigo-200 transition hover:bg-indigo-700 focus:ring-4 focus:ring-indigo-200 focus:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <svg
                                    v-if="isLoading"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    class="size-[17px] animate-spin"
                                    aria-hidden="true"
                                >
                                    <circle
                                        cx="12"
                                        cy="12"
                                        r="9"
                                        stroke="currentColor"
                                        stroke-opacity=".25"
                                        stroke-width="3"
                                    />
                                    <path
                                        d="M21 12a9 9 0 0 0-9-9"
                                        stroke="currentColor"
                                        stroke-width="3"
                                        stroke-linecap="round"
                                    />
                                </svg>
                                <svg
                                    v-else
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    class="size-[17px]"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3ZM19 16l.8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8L19 16Z"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                                {{
                                    isLoading
                                        ? 'Extracting fields…'
                                        : 'Extract structured data'
                                }}
                                <svg
                                    v-if="!isLoading"
                                    viewBox="0 0 20 20"
                                    fill="none"
                                    class="ml-1 size-4"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="M4 10h12m-5-5 5 5-5 5"
                                        stroke="currentColor"
                                        stroke-width="1.6"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                            </button>

                            <div
                                class="mt-6 border-t border-slate-100 pt-5"
                                id="schema"
                            >
                                <div
                                    class="mb-3 flex items-center justify-between"
                                >
                                    <p
                                        class="text-xs font-semibold text-slate-700"
                                    >
                                        Try a sample ticket
                                    </p>
                                    <span
                                        class="text-[10px] font-medium text-slate-400"
                                        >{{ samples.length }} ready to
                                        explore</span
                                    >
                                </div>
                                <div class="grid gap-2 sm:grid-cols-2">
                                    <button
                                        v-for="sample in samples"
                                        :key="sample.id"
                                        type="button"
                                        @click="selectSample(sample)"
                                        class="sample-button group flex min-h-[58px] items-center gap-2.5 rounded-lg border border-slate-200/90 bg-white px-3 text-left transition hover:border-indigo-200 hover:bg-indigo-50/50"
                                    >
                                        <span
                                            class="grid size-7 shrink-0 place-items-center rounded-md"
                                            :class="
                                                sample.category ===
                                                'Refund request'
                                                    ? 'bg-emerald-50 text-emerald-600'
                                                    : sample.category ===
                                                        'Needs review'
                                                      ? 'bg-amber-50 text-amber-600'
                                                      : 'bg-sky-50 text-sky-600'
                                            "
                                        >
                                            <svg
                                                v-if="
                                                    sample.category ===
                                                    'Refund request'
                                                "
                                                viewBox="0 0 20 20"
                                                fill="none"
                                                class="size-4"
                                                aria-hidden="true"
                                            >
                                                <path
                                                    d="M4 7.5h12v8H4v-8ZM6 7.5V6a4 4 0 0 1 8 0v1.5M7 11h6"
                                                    stroke="currentColor"
                                                    stroke-width="1.4"
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                />
                                            </svg>
                                            <svg
                                                v-else
                                                viewBox="0 0 20 20"
                                                fill="none"
                                                class="size-4"
                                                aria-hidden="true"
                                            >
                                                <path
                                                    d="M10 3 18 17H2L10 3Z"
                                                    stroke="currentColor"
                                                    stroke-width="1.4"
                                                    stroke-linejoin="round"
                                                />
                                                <path
                                                    d="M10 8v4M10 14.5h.01"
                                                    stroke="currentColor"
                                                    stroke-width="1.4"
                                                    stroke-linecap="round"
                                                />
                                            </svg>
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span
                                                class="block truncate text-[11px] font-semibold text-slate-700 group-hover:text-indigo-700"
                                                >{{ sample.title }}</span
                                            >
                                            <span
                                                class="mt-0.5 block text-[10px] text-slate-400"
                                                >{{ sample.category }}</span
                                            >
                                        </span>
                                        <svg
                                            viewBox="0 0 20 20"
                                            fill="none"
                                            class="size-3.5 shrink-0 text-slate-300 transition group-hover:translate-x-0.5 group-hover:text-indigo-500"
                                            aria-hidden="true"
                                        >
                                            <path
                                                d="M4 10h12m-5-5 5 5-5 5"
                                                stroke="currentColor"
                                                stroke-width="1.5"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section
                        class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_2px_10px_rgba(15,23,42,0.025)]"
                    >
                        <div
                            class="flex min-h-[77px] items-center justify-between border-b border-slate-100 px-5 py-4 sm:px-6"
                        >
                            <div class="flex items-center gap-3">
                                <span
                                    class="grid size-9 place-items-center rounded-xl bg-[#eef8f4] text-emerald-600"
                                >
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        class="size-[18px]"
                                        aria-hidden="true"
                                    >
                                        <path
                                            d="M8 5H5v14h14V5h-3M9 3h6v4H9V3Z"
                                            stroke="currentColor"
                                            stroke-width="1.6"
                                            stroke-linejoin="round"
                                        />
                                        <path
                                            d="m9 13 2 2 4-4"
                                            stroke="currentColor"
                                            stroke-width="1.6"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                    </svg>
                                </span>
                                <div>
                                    <h2
                                        class="text-sm font-semibold text-slate-800"
                                    >
                                        Structured output
                                    </h2>
                                    <p class="mt-1 text-xs text-slate-400">
                                        Validated against
                                        <span
                                            class="font-medium text-slate-500"
                                            >{{ selectedSchema.label }}</span
                                        >
                                    </p>
                                </div>
                            </div>
                            <button
                                v-if="extraction?.result.payload"
                                type="button"
                                @click="copyResult"
                                class="flex items-center gap-1.5 rounded-md border border-slate-200 px-2.5 py-1.5 text-[11px] font-semibold text-slate-500 transition hover:border-slate-300 hover:bg-slate-50 hover:text-slate-700"
                                :aria-label="
                                    copied ? 'JSON copied' : 'Copy JSON'
                                "
                            >
                                <svg
                                    v-if="!copied"
                                    viewBox="0 0 20 20"
                                    fill="none"
                                    class="size-3.5"
                                    aria-hidden="true"
                                >
                                    <rect
                                        x="7"
                                        y="7"
                                        width="9"
                                        height="10"
                                        rx="1.5"
                                        stroke="currentColor"
                                        stroke-width="1.4"
                                    />
                                    <path
                                        d="M12 7V4.5A1.5 1.5 0 0 0 10.5 3h-6A1.5 1.5 0 0 0 3 4.5v7A1.5 1.5 0 0 0 4.5 13H7"
                                        stroke="currentColor"
                                        stroke-width="1.4"
                                    />
                                </svg>
                                <svg
                                    v-else
                                    viewBox="0 0 20 20"
                                    fill="none"
                                    class="size-3.5 text-emerald-600"
                                    aria-hidden="true"
                                >
                                    <path
                                        d="m4 10 4 4 8-8"
                                        stroke="currentColor"
                                        stroke-width="1.7"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                                {{ copied ? 'Copied' : 'Copy JSON' }}
                            </button>
                            <span
                                v-else
                                class="rounded-md bg-slate-100 px-2 py-1 text-[10px] font-semibold tracking-wide text-slate-500 uppercase"
                                >Step 02</span
                            >
                        </div>

                        <div class="p-5 sm:p-6">
                            <div
                                v-if="extraction"
                                class="mb-4 flex items-center justify-between"
                            >
                                <div
                                    class="flex items-center gap-2"
                                    :class="
                                        extraction.result.valid
                                            ? 'text-emerald-700'
                                            : 'text-amber-700'
                                    "
                                >
                                    <span
                                        class="grid size-6 place-items-center rounded-full"
                                        :class="
                                            extraction.result.valid
                                                ? 'bg-emerald-100'
                                                : 'bg-amber-100'
                                        "
                                    >
                                        <svg
                                            v-if="extraction.result.valid"
                                            viewBox="0 0 20 20"
                                            fill="none"
                                            class="size-3.5"
                                            aria-hidden="true"
                                        >
                                            <path
                                                d="m4 10 4 4 8-8"
                                                stroke="currentColor"
                                                stroke-width="1.8"
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                            />
                                        </svg>
                                        <svg
                                            v-else
                                            viewBox="0 0 20 20"
                                            fill="none"
                                            class="size-3.5"
                                            aria-hidden="true"
                                        >
                                            <path
                                                d="M10 3 18 17H2L10 3Z"
                                                stroke="currentColor"
                                                stroke-width="1.5"
                                                stroke-linejoin="round"
                                            />
                                            <path
                                                d="M10 8v4M10 14.5h.01"
                                                stroke="currentColor"
                                                stroke-width="1.5"
                                                stroke-linecap="round"
                                            />
                                        </svg>
                                    </span>
                                    <span class="text-xs font-semibold">{{
                                        extraction.result.valid
                                            ? 'Schema validation passed'
                                            : 'Needs a quick review'
                                    }}</span>
                                </div>
                                <span
                                    class="font-mono text-[10px] text-slate-400"
                                    >RUN #{{ extraction.job.id }}</span
                                >
                            </div>

                            <div
                                v-if="extraction?.result.errors.length"
                                role="status"
                                class="mb-3 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-3"
                            >
                                <p
                                    class="text-[11px] font-semibold text-amber-800"
                                >
                                    Validation feedback
                                </p>
                                <ul class="mt-1.5 space-y-1">
                                    <li
                                        v-for="error in extraction.result
                                            .errors"
                                        :key="error"
                                        class="flex gap-2 text-[11px] leading-5 text-amber-800"
                                    >
                                        <span
                                            class="mt-[8px] size-1 shrink-0 rounded-full bg-amber-500"
                                        />
                                        {{ error }}
                                    </li>
                                </ul>
                            </div>

                            <div
                                v-if="extraction"
                                class="code-window overflow-hidden rounded-xl bg-[#111827]"
                            >
                                <div
                                    class="flex h-10 items-center justify-between border-b border-white/[0.07] px-4"
                                >
                                    <div
                                        class="flex items-center gap-1.5"
                                        aria-hidden="true"
                                    >
                                        <span
                                            class="size-2 rounded-full bg-[#f87171]"
                                        />
                                        <span
                                            class="size-2 rounded-full bg-[#fbbf24]"
                                        />
                                        <span
                                            class="size-2 rounded-full bg-[#34d399]"
                                        />
                                    </div>
                                    <span
                                        class="font-mono text-[10px] text-slate-500"
                                        >{{ schemaName }}.json</span
                                    >
                                </div>
                                <div
                                    class="min-h-[278px] overflow-auto px-4 py-4 sm:px-5"
                                >
                                    <pre
                                        class="font-mono text-[12px] leading-[1.9] text-[#cbd5e1]"
                                    ><code>{{ preview }}</code></pre>
                                </div>
                            </div>

                            <div
                                v-else
                                class="empty-preview flex min-h-[326px] flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 bg-[#fbfcfe] px-6 text-center"
                            >
                                <span
                                    class="grid size-14 place-items-center rounded-2xl border border-slate-200 bg-white text-indigo-500 shadow-sm shadow-slate-200/50"
                                >
                                    <svg
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        class="size-6"
                                        aria-hidden="true"
                                    >
                                        <path
                                            d="M7 4h10v16H7V4Z"
                                            stroke="currentColor"
                                            stroke-width="1.5"
                                            stroke-linejoin="round"
                                        />
                                        <path
                                            d="m10 9-2 3 2 3m4-6 2 3-2 3"
                                            stroke="currentColor"
                                            stroke-width="1.5"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                    </svg>
                                </span>
                                <h3
                                    class="mt-4 text-sm font-semibold text-slate-700"
                                >
                                    Your JSON will appear here
                                </h3>
                                <p
                                    class="mt-1.5 max-w-xs text-xs leading-5 text-slate-400"
                                >
                                    Choose a schema, add a support message, and
                                    run the extractor to see structured fields.
                                </p>
                                <div class="mt-6 flex items-center gap-2">
                                    <span
                                        class="rounded-md border border-slate-200 bg-white px-2.5 py-1.5 font-mono text-[10px] text-slate-500"
                                        >{{
                                            Object.keys(selectedSchema.fields)
                                                .length
                                        }}
                                        required fields</span
                                    >
                                    <span
                                        class="rounded-md border border-slate-200 bg-white px-2.5 py-1.5 font-mono text-[10px] text-slate-500"
                                        >JSON output</span
                                    >
                                </div>
                            </div>

                            <div
                                class="mt-4 flex items-center justify-between border-t border-slate-100 pt-4"
                            >
                                <span
                                    class="flex items-center gap-1.5 text-[10px] font-medium text-slate-400"
                                >
                                    <svg
                                        viewBox="0 0 20 20"
                                        fill="none"
                                        class="size-3.5 text-emerald-500"
                                        aria-hidden="true"
                                    >
                                        <path
                                            d="M10 2.5 16 5v4.2c0 3.8-2.6 6.8-6 8.3-3.4-1.5-6-4.5-6-8.3V5l6-2.5Z"
                                            stroke="currentColor"
                                            stroke-width="1.4"
                                            stroke-linejoin="round"
                                        />
                                        <path
                                            d="m7 9.5 2 2 4-4"
                                            stroke="currentColor"
                                            stroke-width="1.4"
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                        />
                                    </svg>
                                    Required fields and types checked
                                </span>
                                <span
                                    class="font-mono text-[10px] text-slate-400"
                                    >{{
                                        extraction
                                            ? new Date(
                                                  extraction.job.created_at,
                                              ).toLocaleTimeString([], {
                                                  hour: '2-digit',
                                                  minute: '2-digit',
                                              })
                                            : 'Waiting for input'
                                    }}</span
                                >
                            </div>
                        </div>
                    </section>
                </div>

                <section
                    id="activity"
                    class="mt-6 rounded-2xl border border-slate-200 bg-white px-5 py-5 shadow-[0_2px_10px_rgba(15,23,42,0.025)] sm:px-6"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-800">
                                Recent activity
                            </h2>
                            <p class="mt-1 text-xs text-slate-400">
                                Latest extraction runs in this workspace
                            </p>
                        </div>
                        <span
                            class="rounded-md bg-slate-100 px-2 py-1 text-[10px] font-semibold text-slate-500"
                            >{{ recentJobs.length }} recent</span
                        >
                    </div>
                    <div
                        v-if="recentJobs.length"
                        class="mt-4 divide-y divide-slate-100"
                    >
                        <div
                            v-for="job in recentJobs.slice(0, 4)"
                            :key="job.id"
                            class="flex items-center justify-between gap-4 py-3 first:pt-0 last:pb-0"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <span
                                    class="grid size-8 shrink-0 place-items-center rounded-lg"
                                    :class="
                                        job.result?.valid
                                            ? 'bg-emerald-50 text-emerald-600'
                                            : 'bg-amber-50 text-amber-600'
                                    "
                                >
                                    <svg
                                        viewBox="0 0 20 20"
                                        fill="none"
                                        class="size-4"
                                        aria-hidden="true"
                                    >
                                        <path
                                            d="M5 3.5h7l3 3V16H5V3.5Z"
                                            stroke="currentColor"
                                            stroke-width="1.3"
                                            stroke-linejoin="round"
                                        />
                                        <path
                                            d="M12 3.5v3h3M7.5 10h5M7.5 12.5h5"
                                            stroke="currentColor"
                                            stroke-width="1.3"
                                            stroke-linecap="round"
                                        />
                                    </svg>
                                </span>
                                <div class="min-w-0">
                                    <p
                                        class="truncate text-xs font-semibold text-slate-700"
                                    >
                                        {{ prettySchemaName(job.schema_name) }}
                                    </p>
                                    <p
                                        class="mt-0.5 text-[10px] text-slate-400"
                                    >
                                        Run #{{ job.id }} ·
                                        {{
                                            new Date(
                                                job.created_at,
                                            ).toLocaleString()
                                        }}
                                    </p>
                                </div>
                            </div>
                            <span
                                class="shrink-0 rounded-full px-2.5 py-1 text-[10px] font-semibold"
                                :class="
                                    job.result?.valid
                                        ? 'bg-emerald-50 text-emerald-700'
                                        : 'bg-amber-50 text-amber-700'
                                "
                                >{{
                                    job.result?.valid
                                        ? 'Validated'
                                        : 'Needs review'
                                }}</span
                            >
                        </div>
                    </div>
                    <div
                        v-else
                        class="mt-4 rounded-lg bg-slate-50 px-4 py-5 text-center text-xs text-slate-400"
                    >
                        Your completed extractions will show up here.
                    </div>
                </section>

                <footer
                    class="mt-6 flex flex-col justify-between gap-2 px-1 text-[10px] text-slate-400 sm:flex-row sm:items-center"
                >
                    <p>
                        AI-assisted extraction with a deterministic local mode
                        and schema-first validation.
                    </p>
                    <p>Sample messages are fictional Harbor Desk demo data.</p>
                </footer>
            </main>
        </div>
    </div>
</template>
