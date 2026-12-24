<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, type Directive } from 'vue';
import AccessDeniedDialog from '@/components/AccessDeniedDialog.vue';
import ContactForm from '@/components/ContactForm.vue';
import { useAppearance } from '@/composables/useAppearance';

type Project = { id: number; title: string; description: string; category: string; project_url?: string; image_url?: string | null; created_at: string };
const props = defineProps<{ projects: Project[] }>();

const sections = ['about', 'projects', 'skills', 'data', 'contact'];
const sectionNames: Record<string, string> = { about: 'About me', projects: 'Projects', skills: 'Skills', data: 'Insights', contact: 'Contact' };
const aboutItems = [
    { title: 'Data and BI', text: 'I turn messy records into answers you can act on with PostgreSQL, Apache Hop and Power BI.' },
    { title: 'Web development', text: 'I build Laravel and Vue.js apps that replace manual lists with one easy system.' },
    { title: 'Project management', text: 'I keep scope clear, progress visible and risks flagged early.' },
];
const skillGroups = [
    { title: 'Data analysis and business intelligence', items: ['PostgreSQL', 'Apache Hop', 'Power BI', 'Python', 'Data Analytics', 'MySQL', 'SQLite'] },
    { title: 'Web development', items: ['HTML', 'CSS', 'JavaScript', 'Vue.js', 'Laravel', 'PHP'] },
    { title: 'Project management', items: ['Jira', 'Trello', 'Notion', 'GitHub', 'Planning', 'Scheduling', 'Task Boards', 'Risk Tracking'] },
];
// Official logos from the Devicon set. Tools it lacks get a lettered tile.
const logos: Record<string, string> = { HTML: 'html5', CSS: 'css3', JavaScript: 'javascript', 'Vue.js': 'vuejs', Laravel: 'laravel', PHP: 'php', Python: 'python', MySQL: 'mysql', SQLite: 'sqlite', PostgreSQL: 'postgresql', Jira: 'jira', Trello: 'trello', Notion: 'notion', GitHub: 'github' };
const letters: Record<string, string> = { 'Apache Hop': 'AH', 'Power BI': 'BI', 'Data Analytics': 'DA', Planning: 'PL', Scheduling: 'SC', 'Task Boards': 'TB', 'Risk Tracking': 'RT' };
const official: Record<string, string> = {
    'Apache Hop': 'https://hop.apache.org/img/hop-logo.svg',
    'Power BI': 'https://raw.githubusercontent.com/microsoft/PowerBI-Icons/main/SVG/Power-BI.svg',
};
const logo = (name: string) => official[name] ?? (logos[name] ? `https://cdn.jsdelivr.net/npm/devicon@2.16.0/icons/${logos[name]}/${logos[name]}-original.svg` : '');
const broken = ref<string[]>([]);
const marqueePaused = ref(false);
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// One category filter drives the dashboard and the project grid.
const selected = ref('All');
const categories = computed(() => ['All', ...new Set(props.projects.map((p) => p.category).filter(Boolean))]);
const shown = computed(() => props.projects.filter((p) => selected.value === 'All' || p.category === selected.value));
const toggleCategory = (name: string) => (selected.value = selected.value === name ? 'All' : name);
const byCategory = computed(() =>
    categories.value.slice(1)
        .map((name) => ({ name, total: props.projects.filter((p) => p.category === name).length }))
        .sort((a, b) => b.total - a.total));

// Donut: the four largest categories, with the rest grouped as "Other".
const palette = [
    'var(--primary)',
    'color-mix(in srgb, var(--primary) 55%, var(--foreground))',
    'color-mix(in srgb, var(--primary) 50%, var(--card))',
    'var(--muted-foreground)',
    'var(--border)',
];
const slices = computed(() => {
    const list = byCategory.value.slice(0, 4).map((c) => ({ ...c, other: false }));
    const rest = byCategory.value.slice(4).reduce((sum, c) => sum + c.total, 0);
    if (rest) list.push({ name: 'Other', total: rest, other: true });
    const all = list.reduce((sum, c) => sum + c.total, 0) || 1;
    let offset = 0;
    return list.map((c, i) => {
        const share = (c.total / all) * 100;
        const slice = { ...c, share, offset, color: palette[i] };
        offset += share;
        return slice;
    });
});

// Projects per month (bars) and running total (line), from real dates.
const monthOf = (value: string) => {
    const d = new Date(value);
    return d.getFullYear() * 12 + d.getMonth();
};
const timeline = computed(() => {
    if (!props.projects.length) return [];
    const all = props.projects.map((p) => monthOf(p.created_at));
    const end = Math.max(...all);
    const start = Math.max(end - 11, Math.min(end - 5, ...all));
    const months = shown.value.map((p) => monthOf(p.created_at));
    return Array.from({ length: end - start + 1 }, (_, i) => {
        const m = start + i;
        const name = new Date(Math.floor(m / 12), m % 12).toLocaleString('en', { month: 'short' });
        return {
            label: `${name} ’${String(Math.floor(m / 12)).slice(-2)}`,
            added: months.filter((x) => x === m).length,
            total: months.filter((x) => x <= m).length,
        };
    });
});
const axisMax = computed(() => Math.max(1, Math.ceil(shown.value.length / 4)) * 4);
const ticks = computed(() => [4, 3, 2, 1, 0].map((n) => (axisMax.value / 4) * n));
const points = computed(() =>
    timeline.value.map((m, i) => ({
        ...m,
        x: ((i + 0.5) / timeline.value.length) * 100,
        y: 100 - (m.total / axisMax.value) * 100,
    })));
const line = computed(() => points.value.map((p) => `${p.x},${p.y}`).join(' '));
const area = computed(() =>
    points.value.length ? `${points.value[0].x},100 ${line.value} ${points.value[points.value.length - 1].x},100` : '');
const active = ref<number | null>(null);
const readout = computed(() => points.value[active.value ?? points.value.length - 1]);

// Full-size photo viewer.
const viewer = ref<HTMLDialogElement>();
const viewing = ref<Project | null>(null);
function openPhoto(project: Project) {
    viewing.value = project;
    viewer.value?.showModal();
}

const { updateAppearance } = useAppearance();
function toggleTheme() {
    const root = document.documentElement;
    root.classList.add('theme-switching');
    updateAppearance(root.classList.contains('dark') ? 'light' : 'dark');
    // Turn transitions back on once the new colours have been painted.
    requestAnimationFrame(() => requestAnimationFrame(() => root.classList.remove('theme-switching')));
}

// Fade items in the first time they scroll into view. The value is an optional delay in ms.
const vReveal: Directive<HTMLElement, number | undefined> = {
    mounted(el, { value = 0 }) {
        if (reduced()) return;
        const observer = new IntersectionObserver(([entry]) => {
            if (!entry.isIntersecting) return;
            el.animate([{ opacity: 0, transform: 'translateY(24px) scale(0.97)' }, { opacity: 1, transform: 'none' }], { duration: 600, delay: value, easing: 'cubic-bezier(.2,.7,.2,1)', fill: 'backwards' });
            observer.disconnect();
        });
        observer.observe(el);
    },
};

// On phones, keep a walkthrough box at its tallest height so autoplay does not make the page jump.
const steady = new WeakMap<HTMLElement, ResizeObserver>();
const vSteady: Directive<HTMLElement> = {
    mounted(el) {
        let width = 0;
        let tallest = 0;
        const observer = new ResizeObserver(() => {
            if (el.offsetWidth !== width) {
                width = el.offsetWidth;
                tallest = 0;
                el.style.minHeight = '';
            }
            if (window.innerWidth < 768 && el.offsetHeight > tallest) {
                tallest = el.offsetHeight;
                el.style.minHeight = `${tallest}px`;
            }
        });
        observer.observe(el);
        steady.set(el, observer);
    },
    unmounted: (el) => steady.get(el)?.disconnect(),
};

// Code that types itself, with a preview that builds line by line.
const code = `<nav>Charls Benedict Hidalgo</nav>
<h1>Data analyst</h1>
<p>BI and web developer</p>
<p>Project management</p>
<Chart></Chart>`;
const typed = ref(0);
const built = computed(() => code.slice(0, typed.value).split('</').length - 1);

function type() {
    clearInterval(typing);
    typed.value = 0;
    typing = window.setInterval(() => {
        typed.value = Math.min(code.length, typed.value + 2);
        if (typed.value === code.length) clearInterval(typing);
    }, 50);
}

// Hero background: drifting data points that connect to each other and to the pointer.
const sky = ref<HTMLCanvasElement>();
const pointer = { x: -999, y: -999 };
let dots: { x: number; y: number; vx: number; vy: number }[] = [];
let skyFrame = 0;
let skyVisible = true;
let skyWatcher: IntersectionObserver | undefined;
let resizer: ResizeObserver | undefined;
function draw() {
    const canvas = sky.value;
    const ctx = canvas?.getContext('2d');
    if (!canvas || !ctx) return;
    const { width, height } = canvas;
    ctx.clearRect(0, 0, width, height);
    ctx.fillStyle = ctx.strokeStyle = getComputedStyle(canvas).color;
    const link = (a: { x: number; y: number }, b: { x: number; y: number }, reach: number) => {
        const distance = Math.hypot(a.x - b.x, a.y - b.y);
        if (distance >= reach) return;
        ctx.globalAlpha = (1 - distance / reach) * 0.35;
        ctx.beginPath();
        ctx.moveTo(a.x, a.y);
        ctx.lineTo(b.x, b.y);
        ctx.stroke();
    };
    dots.forEach((d, i) => {
        if (!reduced()) {
            d.x += d.vx;
            d.y += d.vy;
            if (d.x < 0 || d.x > width) d.vx *= -1;
            if (d.y < 0 || d.y > height) d.vy *= -1;
        }
        dots.slice(i + 1).forEach((other) => link(d, other, 110));
        link(d, pointer, 170);
        ctx.globalAlpha = 0.5;
        ctx.beginPath();
        ctx.arc(d.x, d.y, 2, 0, Math.PI * 2);
        ctx.fill();
    });
    if (!reduced() && skyVisible) skyFrame = requestAnimationFrame(draw);
}
function fitSky() {
    const canvas = sky.value;
    if (!canvas) return;
    cancelAnimationFrame(skyFrame);
    canvas.width = canvas.clientWidth;
    canvas.height = canvas.clientHeight;
    dots = Array.from({ length: Math.min(40, Math.max(22, Math.round((canvas.width * canvas.height) / 18000))) }, () => ({
        x: Math.random() * canvas.width, y: Math.random() * canvas.height,
        vx: (Math.random() - 0.5) * 0.4, vy: (Math.random() - 0.5) * 0.4,
    }));
    draw();
}
function movePointer(e: PointerEvent) {
    const box = sky.value?.getBoundingClientRect();
    if (!box) return;
    pointer.x = e.clientX - box.left;
    pointer.y = e.clientY - box.top;
}

// A soft light follows the cursor across any card.
function glow(e: PointerEvent) {
    const card = (e.target as HTMLElement).closest<HTMLElement>('.panel');
    if (!card) return;
    const box = card.getBoundingClientRect();
    card.style.setProperty('--mx', `${e.clientX - box.left}px`);
    card.style.setProperty('--my', `${e.clientY - box.top}px`);
    // Touch screens have no hover, so light the card for a moment after a tap.
    if (e.type === 'pointerdown' && e.pointerType !== 'mouse') {
        card.classList.add('touched');
        window.setTimeout(() => card.classList.remove('touched'), 700);
    }
}

// Small demos visitors can play with.
const bars = ref([40, 65, 50, 80, 60, 95].map((value, id) => ({ id, value })));
const sorted = ref(false);
function sortBars() {
    sorted.value = !sorted.value;
    bars.value = [...bars.value].sort((a, b) => (sorted.value ? b.value - a.value : a.id - b.id));
}
const devices = [{ name: 'Desktop', width: '100%' }, { name: 'Tablet', width: '60%' }, { name: 'Phone', width: '7rem' }];
const device = ref(devices[0]);

// Data analysis walkthrough, using made-up sample sales.
const raw = [
    { month: 'Jan', region: 'north', sales: 120 }, { month: 'Feb', region: 'North', sales: 135 },
    { month: 'Feb', region: 'North', sales: 135 }, { month: 'Mar', region: 'NORTH', sales: null },
    { month: 'Apr', region: 'North', sales: 162 }, { month: 'May', region: 'north ', sales: 158 },
    { month: 'Jun', region: 'North', sales: 190 },
];
const unique = raw.filter((row, i) => raw.findIndex((r) => r.month === row.month) === i);
const known = unique.flatMap((r) => (r.sales === null ? [] : [r.sales])).sort((a, b) => a - b);
const median = known[Math.floor(known.length / 2)];
const clean = unique.map((r) => ({ month: r.month, region: 'North', sales: r.sales ?? median, filled: r.sales === null }));
const total = clean.reduce((sum, r) => sum + r.sales, 0);
const average = Math.round(total / clean.length);
const best = clean.reduce((a, b) => (b.sales > a.sales ? b : a));
const growthRate = Math.round((clean[clean.length - 1].sales / clean[0].sales - 1) * 100);
const steps = [
    { name: 'Collect', relate: 'Good decisions start with data you can trust.', tool: 'PostgreSQL', file: 'collect.sql', note: 'I gather the records behind your question and check them for gaps and errors. You get: a clear picture of what your data can and cannot answer.', code: 'SELECT month, region, sales\nFROM raw_sales\nORDER BY id;' },
    { name: 'Clean', relate: 'One duplicate or typo can distort a whole report.', tool: 'Apache Hop', file: 'clean_sales.hpl', note: 'I build a repeatable pipeline that removes duplicates, standardizes names and flags filled values. You get: clean data without fixing it by hand each time.', code: '' },
    { name: 'Analyze', relate: 'Numbers matter when they explain what changed.', tool: 'PostgreSQL', file: 'analyze.sql', note: 'I compare periods and look for trends and unusual drops. You get: a direct answer to your question, with the figures behind it.', code: "SELECT month, sales,\n       sales - LAG(sales) OVER (ORDER BY month_no) AS change\nFROM clean_sales\nORDER BY month_no;" },
    { name: 'Visualize', relate: 'A report should be understood at a glance.', tool: 'Power BI', file: 'Sales report', note: 'I turn the findings into an interactive report. Select a month to inspect it. You get: a view you can use to decide your next move.', code: '' },
];
const pipeline = [
    { name: 'Table input', rows: raw.length }, { name: 'Unique rows', rows: clean.length },
    { name: 'String operations', rows: clean.length }, { name: 'Fill with median', rows: clean.length },
    { name: 'Table output', rows: clean.length },
];
const changes = clean.map((r, i) => ({ ...r, change: i ? r.sales - clean[i - 1].sales : null }));
const month = ref<string | null>(null);
const picked = computed(() => clean.find((r) => r.month === month.value));
const cards = computed(() => [
    { label: picked.value ? `${picked.value.month} sales` : 'Total sales', value: picked.value?.sales ?? total },
    { label: 'Monthly average', value: average },
    picked.value
        ? { label: 'Against average', value: `${picked.value.sales >= average ? '+' : ''}${picked.value.sales - average}` }
        : { label: 'Jan to Jun', value: `+${growthRate}%` },
]);
function pickMonth(name: string) {
    playing.value = false;
    month.value = month.value === name ? null : name;
}
const step = ref(0);
const playing = ref(true);
function showStep(index: number) {
    pickStep(index);
    document.getElementById('process')?.scrollIntoView();
}
function pickStep(index: number) {
    playing.value = false;
    step.value = index;
}

// Queries answered from the real project list.
const queries = [
    { name: 'By category', sql: 'SELECT category, COUNT(*) AS total\nFROM projects\nGROUP BY category\nORDER BY total DESC;', columns: ['category', 'total'] },
    { name: 'Latest work', sql: 'SELECT title, category\nFROM projects\nORDER BY created_at DESC\nLIMIT 3;', columns: ['title', 'category'] },
];
const query = ref(0);
const rows = computed<(string | number)[][]>(() =>
    query.value === 0
        ? byCategory.value.map((c) => [c.name, c.total])
        : [...props.projects].sort((a, b) => Date.parse(b.created_at) - Date.parse(a.created_at)).slice(0, 3).map((p) => [p.title, p.category]));

const stats = computed(() => [
    { label: 'Projects', value: props.projects.length },
    { label: 'Categories', value: categories.value.length - 1 },
    { label: 'Skills', value: skillGroups.flatMap((g) => g.items).length },
]);

const spotlight = ref(false);
const current = ref('about');
const seen = ref(false);
const progressBar = ref<HTMLElement>();
const showTop = ref(false);
let scrollFrame = 0;
const count = ref(0);
const analysisPanel = ref<HTMLElement>();
const chartBox = ref<HTMLElement>();
const codeWindow = ref<HTMLElement>();
const statsBar = ref<HTMLElement>();
const entrances: IntersectionObserver[] = [];
// Run an animation only when its element is actually on screen.
function whenSeen(el: HTMLElement | undefined, run: () => void) {
    if (!el) return;
    const observer = new IntersectionObserver(([entry]) => {
        if (!entry.isIntersecting) return;
        observer.disconnect();
        run();
    }, { rootMargin: '0px 0px -10% 0px' });
    observer.observe(el);
    entrances.push(observer);
}
let typing = 0;
let demo = 0;
let countFrame = 0;
let watcher: IntersectionObserver | undefined;
function updateScroll() {
    scrollFrame = 0;
    const room = document.documentElement.scrollHeight - window.innerHeight;
    const progress = room > 0 ? window.scrollY / room : 0;
    if (progressBar.value) progressBar.value.style.transform = `scaleX(${progress})`;
    showTop.value = progress > 0.15;
    // The last section whose top has passed the upper part of the screen is the current one.
    current.value = sections.filter((id) => (document.getElementById(id)?.getBoundingClientRect().top ?? Infinity) < 200).pop() ?? 'about';
}
function onScroll() {
    scrollFrame ||= requestAnimationFrame(updateScroll);
}
onMounted(() => {
    window.addEventListener('scroll', onScroll, { passive: true });
    watcher = new IntersectionObserver(([entry]) => {
        clearInterval(demo);
        if (!entry.isIntersecting) return;
        if (reduced()) playing.value = false;
        else demo = window.setInterval(() => playing.value && (step.value = (step.value + 1) % steps.length), 6000);
    });
    if (analysisPanel.value) watcher.observe(analysisPanel.value);
    whenSeen(chartBox.value, () => (seen.value = true));

    if (sky.value) {
        resizer = new ResizeObserver(fitSky);
        resizer.observe(sky.value);
        skyWatcher = new IntersectionObserver(([entry]) => {
            skyVisible = entry.isIntersecting;
            cancelAnimationFrame(skyFrame);
            if (skyVisible) draw();
        });
        skyWatcher.observe(sky.value);
    }
    whenSeen(codeWindow.value, type);
    if (reduced()) {
        count.value = 1;
        seen.value = true;
        return;
    }
    whenSeen(statsBar.value, () => {
        let start = 0;
        const tick = (now: number) => {
            start ||= now;
            count.value = Math.min(1, (now - start) / 1200);
            if (count.value < 1) countFrame = requestAnimationFrame(tick);
        };
        countFrame = requestAnimationFrame(tick);
    });
});
onBeforeUnmount(() => {
    window.removeEventListener('scroll', onScroll);
    clearInterval(typing);
    clearInterval(demo);
    cancelAnimationFrame(countFrame);
    cancelAnimationFrame(skyFrame);
    cancelAnimationFrame(scrollFrame);
    skyWatcher?.disconnect();
    resizer?.disconnect();
    watcher?.disconnect();
    entrances.forEach((o) => o.disconnect());
});

// Web development walkthrough: one sample task app, shared by every step.
const webSteps = [
    { name: 'Plan', relate: 'We agree on what success looks like before any code.', tool: 'HTML', note: 'We define the problem, the users and what finished means. You get: a clear scope and a screen sketch to approve.', code: '' },
    { name: 'Data', relate: 'A solid structure keeps your information organized.', tool: 'Laravel', note: 'I design how records are stored and linked to their owners. You get: a database that can grow with your needs.', code: "Schema::create('tasks', function (Blueprint $table) {\n    $table->id();\n    $table->foreignId('user_id')->constrained()->cascadeOnDelete();\n    $table->string('title', 60);\n    $table->boolean('done')->default(false);\n    $table->timestamps();\n    $table->index(['user_id', 'done']);\n});" },
    { name: 'Back end', relate: 'Your system should refuse bad input and unknown users.', tool: 'PHP', note: 'The server checks sign-in and validates every request before saving. You get: protection against empty or unauthorized entries.', code: "// routes/web.php\nRoute::middleware('auth')\n    ->post('/tasks', [TaskController::class, 'store']);\n\n// TaskController\npublic function store(Request $request)\n{\n    $data = $request->validate([\n        'title' => ['required', 'string', 'max:60'],\n    ]);\n    $request->user()->tasks()->create($data);\n\n    return back();\n}" },
    { name: 'Front end', relate: 'If people find it easy, they will use it.', tool: 'Vue.js', note: 'I build a responsive screen with clear messages. Try adding a task. You get: an app that works on phone and computer.', code: "const form = useForm({ title: '' });\nconst submit = () => form.post('/tasks', {\n    onSuccess: () => form.reset(),\n});\n\n<form @submit.prevent=\"submit\">\n    <input v-model=\"form.title\">\n    <button>Add</button>\n    <p v-if=\"form.errors.title\">\n        {{ form.errors.title }}\n    </p>\n</form>\n<li v-for=\"task in tasks\" :key=\"task.id\">\n    {{ task.title }}\n</li>" },
    { name: 'Test', relate: 'Problems should be found by me, not by your customers.', tool: 'Laravel', note: 'Automated tests confirm that key actions work and invalid ones are refused. You get: more confidence with every update.', code: "it('saves a valid task', function () {\n    $this->actingAs(User::factory()->create())\n        ->post('/tasks', ['title' => 'Ship it'])\n        ->assertRedirect();\n\n    $this->assertDatabaseHas('tasks', ['title' => 'Ship it']);\n});\n\nit('rejects an empty title', function () {\n    $this->actingAs(User::factory()->create())\n        ->post('/tasks', ['title' => ''])\n        ->assertSessionHasErrors('title');\n});" },
];
const requestPath = ['Vue form', 'Route and sign-in', 'Validation', 'Database', 'Redirect back'];
const sentValid = ref(true);
const testRuns = ref(0);
const taskError = ref('');
function send(valid: boolean) {
    webPlaying.value = false;
    sentValid.value = valid;
    requests.value++;
}
const tasks = ref([{ id: 1, title: 'Restock rice', done: true }, { id: 2, title: 'Order more cups', done: false }]);
const newTask = ref('');
const requests = ref(0);
const webStep = ref(0);
const webPlaying = ref(true);
const webPanel = ref<HTMLElement>();
let webTimer = 0;
let webWatcher: IntersectionObserver | undefined;
function pickWebStep(index: number) {
    webPlaying.value = false;
    webStep.value = index;
}
function addTask() {
    const title = newTask.value.trim();
    taskError.value = title ? '' : 'The title field is required.';
    if (!title) return;
    tasks.value.push({ id: tasks.value.length + 1, title, done: false });
    newTask.value = '';
}
onMounted(() => {
    if (reduced()) webPlaying.value = false;
    webWatcher = new IntersectionObserver(([entry]) => {
        clearInterval(webTimer);
        if (entry.isIntersecting) webTimer = window.setInterval(() => webPlaying.value && (webStep.value = (webStep.value + 1) % webSteps.length), 8000);
    });
    if (webPanel.value) webWatcher.observe(webPanel.value);
});
onBeforeUnmount(() => {
    clearInterval(webTimer);
    webWatcher?.disconnect();
});

// Project management walkthrough: the same shop, with sample tasks.
const pmSteps = [
    { name: 'Initiate', tool: 'Notion', output: 'Charter', relate: 'A clear agreement prevents costly surprises.', note: 'We set the goal, the people involved and what is out of scope. You get: a one-page charter we both agree on.' },
    { name: 'Plan', tool: 'Jira', output: 'Schedule', relate: 'You should know what happens next, and when.', note: 'I break the work into ordered tasks with estimated durations. You get: a realistic schedule you can follow.' },
    { name: 'Execute', tool: 'Trello', output: 'Task board', relate: 'Progress you can see is progress you can trust.', note: 'Select a task to move it across the board. You get: a simple view of what is waiting, active and done.' },
    { name: 'Monitor', tool: 'Jira', output: 'Status report', relate: 'Risks are easier to fix when they are caught early.', note: 'I review progress and risks, then adjust the plan. You get: honest updates, including when something needs to change.' },
    { name: 'Close', tool: 'GitHub', output: 'Handover', relate: 'A project is finished when you can use it confidently.', note: 'I confirm the goal, hand over access and notes, and show your team how it works. You get: a complete handover.' },
];
const charter = [
    { label: 'Goal', value: 'Never run out of stock unnoticed' },
    { label: 'People', value: 'Shop owner, staff and developer' },
    { label: 'In scope', value: 'A shared restock list' },
    { label: 'Out of scope', value: 'Online ordering and payments' },
];
const schedule = [
    { task: 'Requirements', start: 1, days: 2 },
    { task: 'Screen design', start: 3, days: 2 },
    { task: 'Build', start: 5, days: 5 },
    { task: 'Testing', start: 10, days: 2 },
    { task: 'Handover', start: 12, days: 1 },
];
const columns = ['To do', 'Doing', 'Done'];
const cardsBoard = ref([
    { title: 'Confirm requirements', at: 2 }, { title: 'Sketch the screen', at: 2 },
    { title: 'Build the list', at: 1 }, { title: 'Write tests', at: 0 }, { title: 'Train the staff', at: 0 },
]);
const completion = computed(() => Math.round((cardsBoard.value.filter((c) => c.at === 2).length / cardsBoard.value.length) * 100));
const risks = [
    { risk: 'Requirements change midway', response: 'Agree on changes before building them' },
    { risk: 'Staff find it hard to use', response: 'Test the screen with them early' },
    { risk: 'Tasks run late', response: 'Review progress often and adjust the plan' },
];
const pmStep = ref(0);
const pmPlaying = ref(true);
const pmPanel = ref<HTMLElement>();
let pmTimer = 0;
let pmWatcher: IntersectionObserver | undefined;
function pickPmStep(index: number) {
    pmPlaying.value = false;
    pmStep.value = index;
}
function moveCard(card: { at: number }) {
    pmPlaying.value = false;
    card.at = (card.at + 1) % columns.length;
}
function showPm() {
    document.getElementById('manage')?.scrollIntoView();
}
onMounted(() => {
    if (reduced()) pmPlaying.value = false;
    pmWatcher = new IntersectionObserver(([entry]) => {
        clearInterval(pmTimer);
        if (entry.isIntersecting) pmTimer = window.setInterval(() => pmPlaying.value && (pmStep.value = (pmStep.value + 1) % pmSteps.length), 7000);
    });
    if (pmPanel.value) pmWatcher.observe(pmPanel.value);
});
onBeforeUnmount(() => {
    clearInterval(pmTimer);
    pmWatcher?.disconnect();
});
</script>

<template>
    <Head title="Charls Benedict Hidalgo | Data Analyst, BI and Web Developer" />

    <div class="page min-h-screen bg-background text-foreground" @pointermove="glow" @pointerdown="glow">
        <nav class="sticky top-0 z-20 border-b bg-card">
            <div class="absolute bottom-0 left-0 h-0.5 w-full origin-left bg-primary" ref="progressBar" style="transform: scaleX(0)" aria-hidden="true" />
            <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-4 px-4 pt-2 sm:py-3">
                <a href="#top" class="mr-auto min-w-0 truncate font-bold tracking-tight">Charls Benedict Hidalgo</a>
                <div class="order-3 grid w-full grid-cols-5 whitespace-nowrap text-center text-xs sm:order-2 sm:flex sm:w-auto sm:gap-x-4 sm:text-sm">
                    <a v-for="s in sections" :key="s" :href="s === 'about' ? '#top' : `#${s}`" :aria-current="current === s ? 'true' : undefined" class="navlink py-2.5 hover:text-primary sm:py-0" @mouseenter="spotlight = s === 'about'" @mouseleave="spotlight = false" @focus="spotlight = s === 'about'" @blur="spotlight = false">{{ sectionNames[s] }}</a>
                </div>
                <div class="order-2 flex items-center gap-3 text-sm sm:order-3">
                    <button type="button" class="relative h-7 w-14 shrink-0 rounded-full border bg-muted hover:border-primary" aria-label="Switch between light and dark mode" title="Light / dark mode" @click="toggleTheme">
                        <span class="absolute top-0.5 left-0.5 flex size-5.5 items-center justify-center rounded-full bg-primary text-primary-foreground transition-transform duration-300 dark:translate-x-7">
                            <svg class="size-3.5 dark:hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4" /><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5L19 19M5 19l1.5-1.5M17.5 6.5L19 5" /></svg>
                            <svg class="hidden size-3.5 dark:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10z" /></svg>
                        </span>
                    </button>
                    <Link href="/login" class="text-muted-foreground hover:text-primary">Admin<span class="hidden sm:inline"> login</span></Link>
                </div>
            </div>
        </nav>

        <div class="marquee overflow-hidden border-b bg-card py-2" :class="{ paused: marqueePaused }" aria-hidden="true" @click="marqueePaused = !marqueePaused">
            <div class="track flex w-max">
                <ul v-for="n in 2" :key="n" class="flex shrink-0 gap-12 pr-12 text-sm font-semibold text-muted-foreground">
                    <li v-for="(skill, i) in [...skillGroups, ...skillGroups].flatMap((g) => g.items)" :key="i" class="flex items-center gap-2 whitespace-nowrap">
                        <span v-if="logo(skill) && !broken.includes(skill)" class="flex size-6 items-center justify-center rounded bg-white"><img :src="logo(skill)" alt="" class="size-4 object-contain" @error="broken.push(skill)" /></span>
                        {{ skill }}
                    </li>
                </ul>
            </div>
        </div>

        <header id="top" class="hero relative overflow-hidden border-b" @pointermove="movePointer" @pointerdown="movePointer" @pointerleave="pointer.x = pointer.y = -999">
            <canvas ref="sky" class="pointer-events-none absolute inset-0 h-full w-full text-primary" aria-hidden="true" />
            <div class="blob -left-24 top-10" aria-hidden="true" />
            <div class="blob -right-24 bottom-0" style="animation-delay: -8s" aria-hidden="true" />
            <div class="relative mx-auto grid max-w-6xl grid-cols-1 items-center gap-6 px-4 py-6 lg:gap-x-10 lg:gap-y-0 lg:py-4 lg:grid-cols-[1.1fr_1fr]">
                <div class="rise">
                    <div class="flex items-center gap-4">
                        <img src="/images/charls.png" alt="Charls Benedict Hidalgo" width="198" height="215" class="size-16 shrink-0 rounded-full border-2 border-primary bg-white object-cover object-top p-0.5 shadow-lg" />
                        <div>
                            <p class="text-lg font-bold md:text-xl">Charls Benedict Hidalgo</p>
                            <p class="text-sm text-muted-foreground">BS in Information Systems</p>
                        </div>
                    </div>
                    <h1 class="mt-3 text-4xl font-bold tracking-tight md:text-5xl">Data Analyst</h1>
                    <p class="mt-1 text-lg font-semibold text-primary">Business intelligence, web development and project management</p>
                    <p class="mt-3 max-w-xl text-sm leading-6 text-muted-foreground">BS in Information Systems graduate, bridging business and technology. I turn raw data into clear insights, build reliable systems that streamline operations, and manage projects with clear scope, visible progress and early risk tracking.</p>
                    <div class="mt-4 grid grid-cols-2 gap-3 text-center sm:flex sm:flex-wrap">
                        <a href="#projects" class="rounded-lg bg-primary px-5 py-2 font-semibold text-primary-foreground transition hover:-translate-y-0.5">View projects</a>
                        <a href="#skills" class="rounded-lg border bg-card px-5 py-2 font-semibold transition hover:-translate-y-0.5 hover:border-primary">My skills</a>
                    </div>
                </div>

                <figure ref="codeWindow" class="panel rise w-full lg:col-start-2 lg:row-span-2 lg:row-start-1 min-w-0 max-w-md justify-self-center overflow-hidden lg:justify-self-end rounded-2xl border bg-card" style="animation-delay: 150ms">
                    <figcaption class="flex items-center gap-1.5 bg-[#11151f] px-4 py-3 text-xs text-white/60">
                        <span v-for="n in 3" :key="n" class="size-2.5 rounded-full bg-white/20" />
                        <span class="ml-2 mr-auto">Portfolio.vue</span>
                        <button type="button" class="hover:text-white" @click="type">Replay</button>
                    </figcaption>
                    <pre class="h-36 overflow-x-auto bg-[#11151f] px-4 pb-4 text-sm leading-6 text-[#d7deeb]" :aria-label="code"><code aria-hidden="true">{{ code.slice(0, typed) }}<span class="caret" /></code></pre>
                    <div class="h-48 p-4" aria-hidden="true">
                        <p class="piece border-b pb-2 text-xs font-bold" :class="{ on: built >= 1 }">Charls Benedict Hidalgo</p>
                        <p class="piece mt-3 text-2xl font-bold" :class="{ on: built >= 2 }">Data analyst</p>
                        <p class="piece text-sm text-muted-foreground" :class="{ on: built >= 3 }">BI and web developer</p>
                        <p class="piece text-sm text-muted-foreground" :class="{ on: built >= 4 }">Project management</p>
                        <div class="mt-2 flex h-12 items-end gap-2 border-b">
                            <span v-for="(v, i) in [35, 55, 45, 70, 62, 85, 100]" :key="i" class="flex-1 rounded-t bg-primary transition-all duration-700" :style="{ height: built >= 5 ? `${v}%` : '0%', transitionDelay: `${i * 90}ms` }" />
                        </div>
                    </div>
                </figure>

                    <div id="about" class="about max-w-xl lg:col-start-1 lg:mt-4" :class="{ lit: spotlight }">
                        <h2 class="font-bold text-primary">About me</h2>
                        <dl class="mt-2 divide-y border-l-2 border-primary pl-3">
                            <div v-for="item in aboutItems" :key="item.title" class="grid gap-x-3 py-2 sm:grid-cols-[9rem_1fr]">
                                <dt class="text-sm font-bold">{{ item.title }}</dt>
                                <dd><p class="text-sm leading-5 text-muted-foreground">{{ item.text }}</p></dd>
                            </div>
                        </dl>
                    </div>
            </div>
        </header>


        <dl ref="statsBar" class="border-b bg-card">
            <div class="mx-auto grid max-w-6xl grid-cols-3 divide-x px-4">
                <div v-for="s in stats" :key="s.label" class="flex flex-col-reverse items-center py-5">
                    <dt class="text-sm text-muted-foreground">{{ s.label }}</dt>
                    <dd class="text-3xl font-bold tabular-nums">{{ Math.round(s.value * count) }}</dd>
                </div>
            </div>
        </dl>

        <main class="mx-auto max-w-6xl space-y-12 px-4 py-10 sm:space-y-16 sm:py-14">
            <section>
                <h2 class="text-2xl font-bold tracking-tight">What I do</h2>
                <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <article v-reveal class="panel rounded-xl border bg-card p-5">
                        <TransitionGroup name="bars" tag="div" class="flex h-28 items-end gap-3 rounded-lg bg-muted p-3">
                            <div v-for="bar in bars" :key="bar.id" class="flex-1 rounded-t bg-primary text-center text-xs font-semibold text-primary-foreground transition-opacity hover:opacity-70" :style="{ height: `${bar.value}%` }">{{ bar.value }}</div>
                        </TransitionGroup>
                        <button type="button" :aria-pressed="sorted" class="chip mt-3" @click="sortBars">{{ sorted ? 'Restore order' : 'Sort high to low' }}</button>
                        <h3 class="mt-4 text-lg font-bold">Data analysis and business intelligence</h3>
                        <p class="mt-1 text-muted-foreground">Know what is selling, what changed and where to act. I organize your data and turn it into reports that are easy to read.</p>
                        <p class="mt-3 text-sm font-semibold">See each tool at work</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <button type="button" class="chip" @click="showStep(0)">PostgreSQL</button>
                            <button type="button" class="chip" @click="showStep(1)">Apache Hop</button>
                            <button type="button" class="chip" @click="showStep(3)">Power BI</button>
                        </div>
                    </article>
                    <article v-reveal class="panel rounded-xl border bg-card p-5">
                        <div class="flex h-28 justify-center rounded-lg bg-muted p-3" aria-hidden="true">
                            <div :style="{ width: device.width }" class="device flex flex-col gap-2 overflow-hidden rounded-md border bg-card p-2">
                                <span class="h-3 shrink-0 rounded bg-primary" />
                                <div class="flex flex-1 flex-wrap gap-2">
                                    <span v-for="n in 3" :key="n" class="min-w-16 flex-1 rounded bg-muted" />
                                </div>
                            </div>
                        </div>
                        <div class="mt-3 flex gap-2">
                            <button v-for="d in devices" :key="d.name" type="button" :aria-pressed="device.name === d.name" class="chip" @click="device = d">{{ d.name }}</button>
                        </div>
                        <h3 class="mt-4 text-lg font-bold">Web development</h3>
                        <p class="mt-1 text-muted-foreground">Spend less time on manual work with a web app shaped around how you operate, built with Laravel, Vue.js and PHP.</p>
                    </article>
                    <article v-reveal class="panel rounded-xl border bg-card p-5">
                        <div class="grid h-28 grid-cols-3 gap-2 rounded-lg bg-muted p-3" aria-hidden="true">
                            <div v-for="(n, i) in [3, 2, 1]" :key="i" class="space-y-2">
                                <span v-for="c in n" :key="c" class="block h-5 rounded border bg-card" :class="i === 2 ? 'border-primary' : ''" />
                            </div>
                        </div>
                        <button type="button" class="chip mt-3" @click="showPm">See my process</button>
                        <h3 class="mt-4 text-lg font-bold">Project management</h3>
                        <p class="mt-1 text-muted-foreground">Always know where your project stands, with a clear plan, tracked tasks and a proper handover.</p>
                    </article>
                </div>
            </section>

            <section id="projects">
                <h2 class="text-2xl font-bold tracking-tight">Projects</h2>
                <div v-if="projects.length" class="filters mt-4 flex gap-2">
                    <button v-for="c in categories" :key="c" type="button" :aria-pressed="selected === c" class="chip" @click="selected = c">{{ c }}</button>
                </div>
                <p v-else class="mt-6 rounded-xl border bg-card p-8 text-center text-muted-foreground">No projects available yet.</p>

                <div class="mt-6 gap-4 sm:columns-2 lg:columns-3">
                    <article v-for="project in shown" :key="project.id" v-reveal class="panel mb-4 flex break-inside-avoid flex-col overflow-hidden rounded-xl border bg-card transition-colors hover:border-primary">
                        <button v-if="project.image_url" type="button" :aria-label="`View photo of ${project.title}`" class="block w-full overflow-hidden border-b" @click="openPhoto(project)">
                            <img :src="project.image_url" :alt="project.title" loading="lazy" class="aspect-video w-full object-cover object-top transition duration-500 hover:scale-105 motion-reduce:transform-none" />
                        </button>
                        <div class="flex flex-1 flex-col items-start p-4">
                            <span class="rounded-md bg-muted px-2 py-0.5 text-xs font-semibold">{{ project.category }}</span>
                            <h3 class="mt-2 break-words font-bold">{{ project.title }}</h3>
                            <p class="mt-1 line-clamp-3 flex-1 break-words text-sm leading-6 text-muted-foreground">{{ project.description }}</p>
                            <a v-if="project.project_url" :href="project.project_url" target="_blank" rel="noopener noreferrer" class="mt-4 text-sm font-semibold text-primary hover:underline">View project</a>
                        </div>
                    </article>
                </div>
            </section>

            <section id="skills">
                <h2 class="text-2xl font-bold tracking-tight">Skills</h2>
                <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    <div v-for="group in skillGroups" :key="group.title" v-reveal class="panel rounded-xl border bg-card p-5">
                        <h3 class="font-semibold">{{ group.title }}</h3>
                        <ul class="mt-4 grid grid-cols-3 gap-2">
                            <li v-for="(skill, i) in group.items" :key="skill" v-reveal="(i % 3) * 90" class="flex flex-col items-center gap-2 rounded-lg border p-3 text-center text-xs font-medium transition hover:-translate-y-1 hover:border-primary">
                                <span class="flex size-9 items-center justify-center rounded-md bg-white" aria-hidden="true">
                                    <img v-if="logo(skill) && !broken.includes(skill)" :src="logo(skill)" alt="" class="size-6 object-contain" loading="lazy" @error="broken.push(skill)" />
                                    <span v-else class="text-xs font-bold text-neutral-700">{{ letters[skill] }}</span>
                                </span>
                                {{ skill }}
                            </li>
                        </ul>
                    </div>
                </div>
            </section>

            <section id="data">
                <h2 class="text-2xl font-bold tracking-tight">Portfolio insights</h2>
                <p class="mt-2 text-muted-foreground">Live figures from my projects. Pick a category to filter the charts and the project list.</p>

                <div class="filters mt-5 flex gap-2">
                    <button v-for="c in categories" :key="c" type="button" :aria-pressed="selected === c" class="chip" @click="selected = c">{{ c }}</button>
                </div>

                <p v-if="!projects.length" class="panel mt-4 rounded-xl border bg-card p-8 text-center text-muted-foreground">Charts appear once projects are added.</p>
                <div v-else class="mt-4 grid gap-4 lg:grid-cols-3">
                    <figure ref="chartBox" class="panel min-w-0 rounded-xl border bg-card p-4 sm:p-5 lg:col-span-2">
                        <figcaption class="flex flex-wrap items-start justify-between gap-2">
                            <span class="font-semibold">Project growth</span>
                            <span class="text-sm tabular-nums text-muted-foreground" aria-live="polite">{{ readout?.label }}: {{ readout?.added }} added, {{ readout?.total }} total</span>
                        </figcaption>
                        <div class="mt-3 flex gap-4 text-xs text-muted-foreground">
                            <span class="flex items-center gap-1.5"><i class="size-2.5 rounded-sm bg-primary/40" />Added that month</span>
                            <span class="flex items-center gap-1.5"><i class="h-0.5 w-4 bg-primary" />Running total</span>
                        </div>
                        <div class="mt-5 flex gap-2">
                            <div class="flex h-44 flex-col justify-between text-right text-xs tabular-nums text-muted-foreground" aria-hidden="true">
                                <span v-for="t in ticks" :key="t" class="-my-2 leading-4">{{ t }}</span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="relative h-44">
                                    <div class="absolute inset-0 flex flex-col justify-between" aria-hidden="true">
                                        <span v-for="t in ticks" :key="t" class="border-t" :class="t ? 'border-dashed' : ''" />
                                    </div>
                                    <div class="absolute inset-0" :class="['reveal', { on: seen }]">
                                        <div class="absolute inset-0 flex items-end">
                                            <div v-for="(p, i) in points" :key="p.label" class="flex h-full flex-1 items-end justify-center">
                                                <span class="w-1/2 max-w-10 rounded-t transition-all duration-500" :class="active === i ? 'bg-primary/70' : 'bg-primary/35'" :style="{ height: `${(p.added / axisMax) * 100}%` }" />
                                            </div>
                                        </div>
                                        <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 h-full w-full overflow-visible" aria-hidden="true">
                                            <polygon :points="area" fill="var(--primary)" opacity="0.1" />
                                            <polyline :points="line" fill="none" stroke="var(--primary)" stroke-width="2" stroke-linejoin="round" vector-effect="non-scaling-stroke" />
                                        </svg>
                                        <span v-for="p in points" :key="p.label" class="absolute size-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-primary bg-card" :style="{ left: `${p.x}%`, top: `${p.y}%` }" />
                                    </div>
                                    <div class="absolute inset-0 flex">
                                        <button v-for="(p, i) in points" :key="p.label" type="button" class="flex-1 rounded hover:bg-foreground/5" :aria-label="`${p.label}: ${p.added} added, ${p.total} total`" @mouseenter="active = i" @mouseleave="active = null" @focus="active = i" @blur="active = null" @click="active = i" />
                                    </div>
                                </div>
                                <div class="mt-2 flex text-center text-xs text-muted-foreground" aria-hidden="true">
                                    <span v-for="(p, i) in points" :key="p.label" class="flex min-w-0 flex-1 justify-center whitespace-nowrap" :class="[(points.length - 1 - i) % 3 ? 'max-sm:invisible' : '', (points.length - 1 - i) % 2 ? 'sm:max-md:invisible' : '']">{{ p.label }}</span>
                                </div>
                            </div>
                        </div>
                    </figure>

                    <figure class="panel rounded-xl border bg-card p-5">
                        <figcaption class="font-semibold">Category share</figcaption>
                        <div class="relative mx-auto mt-4 size-36">
                            <svg viewBox="0 0 42 42" class="size-full -rotate-90" aria-hidden="true">
                                <circle v-for="s in slices" :key="s.name" cx="21" cy="21" r="16" fill="none" :stroke="s.color" stroke-width="7" pathLength="100" :stroke-dasharray="`${s.share} ${100 - s.share}`" :stroke-dashoffset="-s.offset" class="transition-opacity" :opacity="selected === 'All' || selected === s.name ? 1 : 0.25" />
                            </svg>
                            <p class="absolute inset-0 flex flex-col items-center justify-center">
                                <span class="text-3xl font-bold tabular-nums">{{ shown.length }}</span>
                                <span class="text-xs text-muted-foreground">{{ shown.length === 1 ? 'project' : 'projects' }}</span>
                            </p>
                        </div>
                        <ul class="mt-4 space-y-1 text-sm">
                            <li v-for="s in slices" :key="s.name">
                                <button type="button" :disabled="s.other" :aria-pressed="selected === s.name" class="flex w-full items-center gap-2 rounded-md px-2 py-1 text-left enabled:hover:bg-muted" :class="{ 'bg-muted': selected === s.name }" @click="toggleCategory(s.name)">
                                    <span class="size-2.5 shrink-0 rounded-sm" :style="{ background: s.color }" />
                                    <span class="min-w-0 flex-1 truncate">{{ s.name }}</span>
                                    <span class="tabular-nums">{{ s.total }}</span>
                                    <span class="w-10 text-right tabular-nums text-muted-foreground">{{ Math.round(s.share) }}%</span>
                                </button>
                            </li>
                        </ul>
                    </figure>
                </div>

                <h3 id="process" class="mt-12 text-xl font-bold">How I analyze data</h3>
                <p class="mt-1 text-muted-foreground">A shop owner asks, “Are we selling more?” Here is how I find the answer, using sample sales data.</p>
                <div ref="analysisPanel" class="panel mt-4 overflow-hidden rounded-xl border bg-card">
                    <div class="flex flex-wrap items-center gap-2 border-b p-3 sm:flex-nowrap">
                        <div class="grid w-full grid-cols-4 gap-1 sm:w-auto sm:flex-1 sm:gap-2">
                            <button v-for="(item, i) in steps" :key="item.name" type="button" :aria-pressed="step === i" class="min-w-0 break-words text-left text-[0.7rem] font-semibold sm:text-sm" :class="step >= i ? 'text-foreground' : 'text-muted-foreground'" @click="pickStep(i)">
                                <span class="mb-2 block h-1.5 rounded transition-colors duration-500" :class="step >= i ? 'bg-primary' : 'bg-muted'" />
                                {{ item.name }}
                                <span class="hidden text-[0.7rem] font-normal text-muted-foreground sm:block">{{ item.tool }}</span>
                            </button>
                        </div>
                        <button type="button" class="ml-auto rounded-md border px-4 py-2 text-xs sm:ml-0 sm:px-3 sm:py-1.5" @click="playing = !playing">{{ playing ? 'Pause' : 'Play' }}</button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 border-b px-4 py-2 text-sm">
                        <span class="flex size-7 items-center justify-center rounded bg-white">
                            <img v-if="!broken.includes(steps[step].tool)" :src="logo(steps[step].tool)" alt="" class="size-5 object-contain" @error="broken.push(steps[step].tool)" />
                            <span v-else class="text-xs font-bold text-neutral-700">{{ letters[steps[step].tool] }}</span>
                        </span>
                        <span class="font-semibold">{{ steps[step].tool }}</span>
                        <span class="text-muted-foreground">{{ steps[step].file }}</span>
                        <p class="min-w-0 w-full"><span class="block font-semibold">{{ steps[step].relate }}</span><span class="text-muted-foreground">{{ steps[step].note }}</span></p>
                    </div>
                    <div v-steady class="min-h-96 p-3 sm:p-4">
                        <div v-if="step === 0 || step === 2" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <pre class="codebox min-w-0 overflow-x-auto rounded-lg bg-[#11151f] p-4 text-sm leading-6 text-[#d7deeb]"><code>{{ steps[step].code }}</code></pre>
                            <div class="min-w-0 overflow-x-auto rounded-lg border">
                                <table :key="step" class="w-full text-left text-sm tabular-nums">
                                    <thead class="bg-muted">
                                        <tr><th class="px-3 py-1.5">month</th><th>{{ step === 0 ? 'region' : 'sales' }}</th><th class="px-3 text-right">{{ step === 0 ? 'sales' : 'change' }}</th></tr>
                                    </thead>
                                    <tbody v-if="step === 0">
                                        <tr v-for="(r, i) in raw" :key="i" class="row border-t" :style="{ animationDelay: `${i * 80}ms` }">
                                            <td class="px-3 py-1" :class="{ bad: i === 2 }">{{ r.month }}</td>
                                            <td :class="{ bad: r.region !== 'North' }"><span class="whitespace-pre">{{ r.region }}</span></td>
                                            <td class="px-3 text-right" :class="{ bad: r.sales === null }">{{ r.sales ?? 'NULL' }}</td>
                                        </tr>
                                    </tbody>
                                    <tbody v-else>
                                        <tr v-for="(r, i) in changes" :key="r.month" class="row border-t" :style="{ animationDelay: `${i * 80}ms` }">
                                            <td class="px-3 py-1">{{ r.month }}</td>
                                            <td>{{ r.sales }}</td>
                                            <td class="px-3 text-right" :class="{ good: (r.change ?? 0) > 0, bad: (r.change ?? 0) < 0 }">{{ r.change === null ? 'NULL' : r.change > 0 ? `+${r.change}` : r.change }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                                <p class="border-t px-3 py-1.5 text-xs text-muted-foreground">{{ step === 0 ? raw.length : changes.length }} rows returned</p>
                            </div>
                        </div>

                        <div v-else-if="step === 1">
                            <ol class="canvas flex flex-col items-center rounded-lg border p-4 lg:flex-row">
                                <template v-for="(node, i) in pipeline" :key="node.name">
                                    <li v-if="i" class="flow" aria-hidden="true" />
                                    <li class="row w-40 rounded-md border-2 border-primary bg-card p-2 text-center text-xs lg:w-auto lg:flex-1" :style="{ animationDelay: `${i * 250}ms` }">
                                        <span class="block font-semibold">{{ node.name }}</span>
                                        <span class="tabular-nums text-muted-foreground">✓ {{ node.rows }} rows</span>
                                    </li>
                                </template>
                            </ol>
                            <p class="mt-4 text-sm font-semibold">Preview of the output</p>
                            <ul class="mt-2 grid grid-cols-2 gap-2 text-sm tabular-nums sm:grid-cols-3 lg:grid-cols-6">
                                <li v-for="r in clean" :key="r.month" class="rounded-md border p-2">
                                    <span class="block text-xs text-muted-foreground">{{ r.month }}, {{ r.region }}</span>
                                    <span :class="{ good: r.filled }">{{ r.sales }}{{ r.filled ? ' (filled)' : '' }}</span>
                                </li>
                            </ul>
                        </div>

                        <div v-else class="rounded-lg bg-muted p-3">
                            <div class="flex flex-wrap gap-1">
                                <button v-for="r in clean" :key="r.month" type="button" :aria-pressed="month === r.month" class="chip bg-card" @click="pickMonth(r.month)">{{ r.month }}</button>
                            </div>
                            <dl class="mt-3 grid grid-cols-3 gap-2">
                                <div v-for="c in cards" :key="c.label" class="flex flex-col-reverse rounded-md border bg-card p-3">
                                    <dt class="text-xs text-muted-foreground">{{ c.label }}</dt>
                                    <dd class="text-2xl font-bold tabular-nums">{{ c.value }}</dd>
                                </div>
                            </dl>
                            <div class="mt-2 rounded-md border bg-card p-3">
                                <p class="text-xs font-semibold">Sales by month, with average line</p>
                                <div class="relative mt-6 flex h-32 items-end gap-2 sm:gap-4">
                                    <button v-for="(r, i) in clean" :key="r.month" type="button" :aria-label="`${r.month}: ${r.sales}`" class="column relative flex-1 rounded-t bg-primary transition-opacity" :class="month && month !== r.month ? 'opacity-30' : ''" :style="{ height: `${(r.sales / best.sales) * 100}%`, animationDelay: `${i * 100}ms` }" @click="pickMonth(r.month)">
                                        <span class="absolute -top-5 left-0 w-full text-center text-xs tabular-nums">{{ r.sales }}</span>
                                    </button>
                                    <span class="pointer-events-none absolute inset-x-0 border-t border-dashed border-foreground" :style="{ bottom: `${(average / best.sales) * 100}%` }" />
                                </div>
                                <div class="mt-1 flex gap-2 text-center text-xs text-muted-foreground sm:gap-4">
                                    <span v-for="r in clean" :key="r.month" class="flex-1">{{ r.month }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="panel mt-4 overflow-hidden rounded-xl border bg-card">
                    <div class="flex flex-wrap items-center gap-2 border-b p-3">
                        <h3 class="mr-auto text-sm font-semibold">Query my projects</h3>
                        <button v-for="(q, i) in queries" :key="q.name" type="button" :aria-pressed="query === i" class="chip" @click="query = i">{{ q.name }}</button>
                    </div>
                    <div class="grid md:grid-cols-2">
                        <pre class="codebox min-w-0 overflow-x-auto bg-[#11151f] p-4 text-sm leading-6 text-[#d7deeb]"><code>{{ queries[query].sql }}</code></pre>
                        <div class="overflow-x-auto p-4">
                            <table class="w-full text-left text-sm">
                                <thead>
                                    <tr><th v-for="c in queries[query].columns" :key="c" class="border-b pb-2 font-semibold">{{ c }}</th></tr>
                                </thead>
                                <tbody :key="query">
                                    <tr v-for="(row, i) in rows" :key="i" class="row" :style="{ animationDelay: `${i * 100}ms` }">
                                        <td v-for="(cell, j) in row" :key="j" class="break-words border-b py-2 pr-3">{{ cell }}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <p v-if="!rows.length" class="mt-3 text-sm text-muted-foreground">No rows yet.</p>
                        </div>
                    </div>
                </div>

                <h3 class="mt-12 text-xl font-bold">How I develop web applications</h3>
                <p class="mt-1 text-muted-foreground">The same shop says, “We keep forgetting what to restock.” Here is how I build them a simple list.</p>
                <div ref="webPanel" class="panel mt-4 overflow-hidden rounded-xl border bg-card">
                    <div class="flex flex-wrap items-center gap-2 border-b p-3 sm:flex-nowrap">
                        <div class="grid w-full grid-cols-5 gap-1 sm:w-auto sm:flex-1 sm:gap-2">
                            <button v-for="(item, i) in webSteps" :key="item.name" type="button" :aria-pressed="webStep === i" class="min-w-0 break-words text-left text-[0.7rem] font-semibold sm:text-sm" :class="webStep >= i ? 'text-foreground' : 'text-muted-foreground'" @click="pickWebStep(i)">
                                <span class="mb-2 block h-1.5 rounded transition-colors duration-500" :class="webStep >= i ? 'bg-primary' : 'bg-muted'" />
                                {{ item.name }}
                                <span class="hidden text-[0.7rem] font-normal text-muted-foreground sm:block">{{ item.tool }}</span>
                            </button>
                        </div>
                        <button type="button" class="ml-auto rounded-md border px-4 py-2 text-xs sm:ml-0 sm:px-3 sm:py-1.5" @click="webPlaying = !webPlaying">{{ webPlaying ? 'Pause' : 'Play' }}</button>
                    </div>
                    <div class="flex items-center gap-2 border-b px-4 py-2 text-sm">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded bg-white"><img :src="logo(webSteps[webStep].tool)" alt="" class="size-5 object-contain" /></span>
                        <p class="min-w-0"><span class="block font-semibold">{{ webSteps[webStep].relate }}</span><span class="text-muted-foreground">{{ webSteps[webStep].note }}</span></p>
                    </div>
                    <div v-steady class="min-h-96 p-3 sm:p-4">
                        <div v-if="webStep === 0" class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <div class="min-w-0 text-sm">
                                <p class="font-semibold">The request: “We need one list of what to restock.”</p>
                                <p class="mt-3 text-muted-foreground">It is finished when:</p>
                                <ul class="mt-2 space-y-2">
                                    <li v-for="(goal, i) in ['A person can type a task and add it', 'An empty task is refused with a clear message', 'Only signed-in people can add tasks', 'It works on phone and computer']" :key="goal" class="row rounded-md border px-3 py-2" :style="{ animationDelay: `${i * 150}ms` }">✓ {{ goal }}</li>
                                </ul>
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap gap-2">
                                    <button v-for="d in devices" :key="d.name" type="button" :aria-pressed="device.name === d.name" class="chip" @click="webPlaying = false; device = d">{{ d.name }}</button>
                                </div>
                                <div class="canvas mt-2 flex justify-center rounded-lg border p-4">
                                    <div :style="{ width: device.width }" class="device space-y-2 overflow-hidden rounded-md border-2 border-dashed bg-card p-2 text-xs">
                                        <p class="font-bold">Shop to-do list</p>
                                        <p class="rounded border px-2 py-1 text-muted-foreground">Type a task</p>
                                        <p class="rounded bg-primary py-1 text-center font-semibold text-primary-foreground">Add</p>
                                        <p v-for="n in 2" :key="n" class="row rounded bg-muted px-2 py-2" :style="{ animationDelay: `${n * 200}ms` }">Task {{ n }}</p>
                                    </div>
                                </div>
                                <p class="mt-2 text-center text-xs text-muted-foreground">Early sketch of the screen</p>
                            </div>
                        </div>
                        <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2">
                            <pre class="codebox min-w-0 overflow-x-auto rounded-lg bg-[#11151f] p-4 text-sm leading-6 text-[#d7deeb]"><code>{{ webSteps[webStep].code }}</code></pre>
                            <div v-if="webStep === 1" class="min-w-0 overflow-x-auto rounded-lg border">
                                <table class="w-full text-left text-sm">
                                    <thead class="bg-muted"><tr><th class="px-3 py-1.5">id</th><th>title</th><th class="px-3">done</th></tr></thead>
                                    <tbody>
                                        <tr v-for="(t, i) in tasks" :key="t.id" class="row border-t" :style="{ animationDelay: `${i * 80}ms` }">
                                            <td class="px-3 py-1">{{ t.id }}</td><td class="break-all">{{ t.title }}</td><td class="px-3" :class="{ good: t.done }">{{ t.done }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div v-else-if="webStep === 2" class="min-w-0 rounded-lg border p-3">
                                <div class="flex flex-wrap gap-2">
                                    <button type="button" class="chip" @click="send(true)">Send valid title</button>
                                    <button type="button" class="chip" @click="send(false)">Send empty title</button>
                                </div>
                                <ol :key="requests" class="mt-3 space-y-2 text-xs">
                                    <li v-for="(node, i) in sentValid ? requestPath : requestPath.slice(0, 3)" :key="node" class="row rounded-md border-2 border-primary px-3 py-1.5 font-semibold" :class="{ bad: !sentValid && i === 2 }" :style="{ animationDelay: `${i * 300}ms` }">{{ i + 1 }}. {{ node }}</li>
                                </ol>
                                <p :key="`result-${requests}`" class="row mt-3 text-sm" style="animation-delay: 1200ms" aria-live="polite">{{ sentValid ? 'Saved, then redirected back with the updated list.' : 'Rejected: the title field is required. Nothing is saved.' }}</p>
                            </div>
                            <div v-else-if="webStep === 4" class="min-w-0 rounded-lg border p-3">
                                <button type="button" class="chip" @click="webPlaying = false; testRuns++">Run tests again</button>
                                <ul :key="testRuns" class="mt-3 space-y-2 text-sm">
                                    <li class="row good">✓ saves a valid task</li>
                                    <li class="row good" style="animation-delay: 500ms">✓ rejects an empty title</li>
                                </ul>
                                <p class="mt-3 text-xs text-muted-foreground">Test run simulated for this demo.</p>
                            </div>
                            <div v-else class="min-w-0 rounded-lg bg-muted p-3">
                                <div class="flex gap-2">
                                    <input v-model="newTask" maxlength="60" aria-label="New task" placeholder="Type a task" class="min-w-0 flex-1 rounded-md border bg-card px-3 py-1.5 text-base sm:text-sm" @focus="webPlaying = false" @keyup.enter="addTask" />
                                    <button type="button" class="chip bg-card" @click="addTask">Add</button>
                                </div>
                                <p v-if="taskError" class="mt-2 text-sm text-destructive" role="alert">{{ taskError }}</p>
                                <TransitionGroup name="bars" tag="ul" class="mt-3 max-h-64 space-y-2 overflow-y-auto">
                                    <li v-for="t in tasks" :key="t.id" class="row rounded-md border bg-card px-3 py-2 text-sm">
                                        <span class="break-words">{{ t.title }}</span>
                                    </li>
                                </TransitionGroup>
                                <p class="mt-2 text-xs text-muted-foreground" aria-live="polite">{{ tasks.length }} tasks in the list</p>
                            </div>
                        </div>
                    </div>
                </div>

                <h3 id="manage" class="mt-12 text-xl font-bold">How I manage projects</h3>
                <p class="mt-1 text-muted-foreground">The shop owner asks, “When will it be ready?” Here is how I keep the work on track, using a sample plan.</p>
                <div ref="pmPanel" class="panel mt-4 overflow-hidden rounded-xl border bg-card">
                    <div class="flex flex-wrap items-center gap-2 border-b p-3 sm:flex-nowrap">
                        <div class="grid w-full grid-cols-5 gap-1 sm:w-auto sm:flex-1 sm:gap-2">
                            <button v-for="(item, i) in pmSteps" :key="item.name" type="button" :aria-pressed="pmStep === i" class="min-w-0 break-words text-left text-[0.7rem] font-semibold sm:text-sm" :class="pmStep >= i ? 'text-foreground' : 'text-muted-foreground'" @click="pickPmStep(i)">
                                <span class="mb-2 block h-1.5 rounded transition-colors duration-500" :class="pmStep >= i ? 'bg-primary' : 'bg-muted'" />
                                {{ item.name }}
                                <span class="hidden text-[0.7rem] font-normal text-muted-foreground sm:block">{{ item.output }}</span>
                            </button>
                        </div>
                        <button type="button" class="ml-auto rounded-md border px-4 py-2 text-xs sm:ml-0 sm:px-3 sm:py-1.5" @click="pmPlaying = !pmPlaying">{{ pmPlaying ? 'Pause' : 'Play' }}</button>
                    </div>
                    <div class="flex items-center gap-2 border-b px-4 py-2 text-sm">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded bg-white"><img :src="logo(pmSteps[pmStep].tool)" :alt="pmSteps[pmStep].tool" :title="pmSteps[pmStep].tool" class="size-5 object-contain" /></span>
                        <p class="min-w-0"><span class="block font-semibold">{{ pmSteps[pmStep].relate }}</span><span class="text-muted-foreground">{{ pmSteps[pmStep].note }}</span></p>
                    </div>
                    <div v-steady class="min-h-96 p-3 sm:p-4">
                        <dl v-if="pmStep === 0" class="grid gap-3 sm:grid-cols-2">
                            <div v-for="(c, i) in charter" :key="c.label" class="row rounded-lg border p-4" :style="{ animationDelay: `${i * 120}ms` }">
                                <dt class="text-xs text-muted-foreground">{{ c.label }}</dt>
                                <dd class="mt-1 font-semibold">{{ c.value }}</dd>
                            </div>
                        </dl>
                        <ul v-else-if="pmStep === 1" class="space-y-3 text-sm">
                            <li v-for="(t, i) in schedule" :key="t.task" class="grid grid-cols-[7rem_1fr] items-center gap-3">
                                <span>{{ t.task }}<span class="block text-xs text-muted-foreground">{{ t.days }} {{ t.days === 1 ? 'day' : 'days' }}</span></span>
                                <span class="relative h-6 rounded bg-muted">
                                    <span class="row absolute inset-y-0 rounded bg-primary" :style="{ left: `${((t.start - 1) / 12) * 100}%`, width: `${(t.days / 12) * 100}%`, animationDelay: `${i * 150}ms` }" />
                                </span>
                            </li>
                        </ul>
                        <div v-else-if="pmStep === 2" class="grid gap-3 sm:grid-cols-3">
                            <div v-for="(column, i) in columns" :key="column" class="rounded-lg bg-muted p-3">
                                <p class="text-sm font-semibold">{{ column }} ({{ cardsBoard.filter((c) => c.at === i).length }})</p>
                                <button v-for="card in cardsBoard.filter((c) => c.at === i)" :key="card.title" type="button" class="row mt-2 block w-full rounded-md border bg-card px-3 py-2 text-left text-sm hover:border-primary" :aria-label="`${card.title}, move to ${columns[(i + 1) % 3]}`" @click="moveCard(card)">{{ card.title }}</button>
                            </div>
                        </div>
                        <div v-else-if="pmStep === 3">
                            <p class="flex justify-between text-sm font-semibold"><span>Tasks completed</span><span class="tabular-nums">{{ completion }}%</span></p>
                            <span class="mt-2 block h-3 rounded bg-muted"><span class="block h-3 rounded bg-primary transition-all duration-500" :style="{ width: `${completion}%` }" /></span>
                            <ul class="mt-4 space-y-2 text-sm">
                                <li v-for="(r, i) in risks" :key="r.risk" class="row grid gap-1 rounded-md border p-3 sm:grid-cols-2" :style="{ animationDelay: `${i * 150}ms` }">
                                    <span class="font-semibold">Risk: {{ r.risk }}</span>
                                    <span class="text-muted-foreground">Response: {{ r.response }}</span>
                                </li>
                            </ul>
                        </div>
                        <ul v-else class="space-y-2 text-sm">
                            <li v-for="(item, i) in ['Goal checked with the owner', 'Staff shown how to use it', 'Notes and access handed over', 'Lessons recorded for next time']" :key="item" class="row rounded-md border px-3 py-2" :style="{ animationDelay: `${i * 150}ms` }">✓ {{ item }}</li>
                        </ul>
                    </div>
                </div>
            </section>

            <ContactForm />
        </main>

        <dialog ref="viewer" class="m-auto w-[min(60rem,94vw)] rounded-lg border bg-card p-3 text-card-foreground backdrop:bg-black/80" @click.self="viewer?.close()">
            <img v-if="viewing?.image_url" :src="viewing.image_url" :alt="viewing.title" class="max-h-[75vh] w-full object-contain" />
            <div class="mt-3 flex items-center justify-between gap-3">
                <p class="font-semibold">{{ viewing?.title }}</p>
                <button type="button" class="rounded-md border px-3 py-1.5 text-sm" @click="viewer?.close()">Close</button>
            </div>
        </dialog>

        <Transition name="pop">
            <a v-show="showTop" href="#top" aria-label="Back to top" class="to-top fixed right-4 z-10 flex size-11 items-center justify-center rounded-full bg-primary text-sm font-semibold text-primary-foreground shadow-lg sm:size-auto sm:px-4 sm:py-2"><span class="sm:hidden" aria-hidden="true">↑</span><span class="hidden sm:inline">Back to top</span></a>
        </Transition>

        <AccessDeniedDialog />

        <footer class="border-t bg-card px-4 py-8 text-center text-sm text-muted-foreground">
            <p>© {{ new Date().getFullYear() }} Charls Benedict Hidalgo. All rights reserved.</p>
            <p class="mt-1">Built with Laravel, Vue.js, Inertia.js and SQLite.</p>
        </footer>
    </div>
</template>

<style scoped>
[id] { scroll-margin-top: 6rem; }
.page :is(a, button):focus-visible { outline: 2px solid var(--primary); outline-offset: 2px; }
.navlink { border-bottom: 2px solid transparent; }
.navlink[aria-current] { border-color: var(--primary); font-weight: 600; }
.about p { transition: color .3s; }
.about:target p, .about.lit p { color: var(--foreground); }
.hero { background: radial-gradient(60rem 30rem at 85% 0%, color-mix(in srgb, var(--primary) 14%, transparent), transparent 70%); }
.blob { position: absolute; width: 22rem; height: 22rem; border-radius: 999px; background: radial-gradient(closest-side, var(--primary), transparent); opacity: .14; }
.rise { animation: rise .7s ease-out both; }
.track { animation: slide 55s linear infinite; }
@media (hover: hover) { .marquee:hover .track { animation-play-state: paused; } .panel:hover::after { opacity: 1; } .chip:hover { border-color: var(--primary); } }
.device { transition: width .6s ease; }
.bars-move { transition: transform .6s ease; }
.panel { position: relative; box-shadow: var(--shadow); }
.panel::after { content: ''; position: absolute; inset: 0; pointer-events: none; border-radius: inherit; opacity: 0; transition: opacity .3s; background: radial-gradient(16rem circle at var(--mx, 50%) var(--my, 50%), color-mix(in srgb, var(--primary) 14%, transparent), transparent 70%); }
.panel.touched::after { opacity: 1; }
.chip { border: 1px solid var(--border); border-radius: 999px; padding: .45rem 1rem; font-size: .875rem; }
.chip[aria-pressed='true'] { background: var(--primary); border-color: var(--primary); color: var(--primary-foreground); }
.reveal { clip-path: inset(-8px 100% -8px -8px); transition: clip-path 1.4s ease-out; }
.reveal.on { clip-path: inset(-8px); }
.piece { opacity: 0; transform: translateY(10px); transition: opacity .4s, transform .4s; }
.piece.on { opacity: 1; transform: none; }
.canvas { background-image: radial-gradient(var(--border) 1px, transparent 1px); background-size: 14px 14px; }
.flow { width: 2px; height: 1.25rem; background: repeating-linear-gradient(to bottom, var(--primary) 0 5px, transparent 5px 9px); animation: flow-down .6s linear infinite; }
@keyframes flow-down { to { background-position: 0 9px; } }
@keyframes flow-right { to { background-position: 9px 0; } }
@media (min-width: 1024px) { .flow { width: 1.75rem; height: 2px; background: repeating-linear-gradient(to right, var(--primary) 0 5px, transparent 5px 9px); animation-name: flow-right; } }
.row { animation: row-in .35s ease-out both; }
.column { transform-origin: bottom; animation: grow .7s ease-out both; }
.bad { background: color-mix(in srgb, var(--destructive) 16%, transparent); color: var(--destructive); }
.good { color: var(--primary); font-weight: 600; }
.caret { display: inline-block; width: 2px; height: 1em; margin-left: 2px; vertical-align: text-bottom; background: #d4af4a; animation: blink 1s steps(1) infinite; }
.page { overflow-x: clip; }
.blob { animation: float 16s ease-in-out infinite alternate; }
.to-top { bottom: calc(1rem + env(safe-area-inset-bottom, 0px)); }
.pop-enter-active, .pop-leave-active { transition: opacity .25s, transform .25s; }
.pop-enter-from, .pop-leave-to { opacity: 0; transform: translateY(12px) scale(.8); }
.page :is(button, a):active { scale: .96; }
@media (max-width: 639px) {
    .navlink[aria-current] { background: color-mix(in srgb, var(--primary) 12%, transparent); }
    .filters { overflow-x: auto; margin-inline: -1rem; padding: 2px 1rem; scrollbar-width: none; }
    .filters > * { flex-shrink: 0; }
    .chip { min-height: 2.5rem; }
    .codebox { font-size: .75rem; }
    .track { animation-duration: 40s; }
}
@media (min-width: 640px) { .filters { flex-wrap: wrap; } }
@keyframes float { to { transform: translate(3rem, -2rem) scale(1.15); } }
.marquee.paused .track { animation-play-state: paused; }
@keyframes rise { from { opacity: 0; transform: translateY(20px); } }
@keyframes slide { to { transform: translateX(-50%); } }
@keyframes grow { from { transform: scaleY(0); } }
@keyframes row-in { from { opacity: 0; transform: translateX(-10px); } }
@keyframes blink { 50% { opacity: 0; } }
@media (prefers-reduced-motion: reduce) {
    .caret, .row, .column, .rise, .blob, .flow { animation: none; }
    .reveal, .piece, .device, .bars-move, .about, .pop-enter-active, .pop-leave-active { transition: none; }
}
</style>
<style>
@media (prefers-reduced-motion: no-preference) { html { scroll-behavior: smooth; } }
html:not(.dark) .page {
    --background: #f6f5f1; --foreground: #17171a; --card: #ffffff; --card-foreground: #17171a;
    --primary: #8c6710; --primary-foreground: #ffffff; --muted: #efede6; --muted-foreground: #57554f;
    --accent: #f5ecd2; --accent-foreground: #4a3706; --border: #e2ded2;
    --shadow: 0 1px 2px rgb(60 45 10 / .06), 0 12px 28px -16px rgb(60 45 10 / .28);
}
html:not(.dark) .page .blob { background: radial-gradient(closest-side, #d4af4a, transparent); opacity: .3; }
html:not(.dark) .page .hero { background-color: #fffefb; }
.theme-switching *, .theme-switching *::before, .theme-switching *::after { transition: none !important; }
</style>