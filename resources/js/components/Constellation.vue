<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue';

// Drifting data points that connect to each other and to the pointer. Fills its parent.
type Point = { x: number; y: number };
const sky = ref<HTMLCanvasElement>();
const pointer = { x: -999, y: -999 };
let dots: (Point & { vx: number; vy: number })[] = [];
let frame = 0;
let resizer: ResizeObserver | undefined;
let host: HTMLElement | null = null;
const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function draw() {
    const canvas = sky.value;
    const ctx = canvas?.getContext('2d');
    if (!canvas || !ctx) return;
    const { width, height } = canvas;
    ctx.clearRect(0, 0, width, height);
    ctx.fillStyle = ctx.strokeStyle = getComputedStyle(canvas).color;
    const link = (a: Point, b: Point, reach: number) => {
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
    if (!reduced()) frame = requestAnimationFrame(draw);
}
function fit() {
    const canvas = sky.value;
    if (!canvas) return;
    cancelAnimationFrame(frame);
    canvas.width = canvas.clientWidth;
    canvas.height = canvas.clientHeight;
    dots = Array.from({ length: Math.min(70, Math.round(canvas.width / 18)) }, () => ({
        x: Math.random() * canvas.width,
        y: Math.random() * canvas.height,
        vx: (Math.random() - 0.5) * 0.4,
        vy: (Math.random() - 0.5) * 0.4,
    }));
    draw();
}
function move(event: PointerEvent) {
    const box = sky.value?.getBoundingClientRect();
    if (!box) return;
    pointer.x = event.clientX - box.left;
    pointer.y = event.clientY - box.top;
}
function leave() {
    pointer.x = pointer.y = -999;
}
onMounted(() => {
    if (!sky.value) return;
    host = sky.value.parentElement;
    host?.addEventListener('pointermove', move);
    host?.addEventListener('pointerleave', leave);
    resizer = new ResizeObserver(fit);
    resizer.observe(sky.value);
});
onBeforeUnmount(() => {
    cancelAnimationFrame(frame);
    resizer?.disconnect();
    host?.removeEventListener('pointermove', move);
    host?.removeEventListener('pointerleave', leave);
});
</script>

<template>
    <canvas ref="sky" class="pointer-events-none absolute inset-0 h-full w-full" style="color: #d4af4a" aria-hidden="true" />
</template>