import { onBeforeUnmount, onMounted } from 'vue';
import './admin-motion.css';

// Scroll reveals and tap feedback shared by the admin pages.
export function useAdminMotion() {
    let observer: IntersectionObserver | undefined;

    function tap(event: PointerEvent) {
        if (event.pointerType === 'mouse') return;
        const card = (event.target as HTMLElement).closest<HTMLElement>('.admin .panel, .admin .hero');
        if (!card) return;
        card.classList.add('touched');
        window.setTimeout(() => card.classList.remove('touched'), 600);
    }

    onMounted(() => {
        document.addEventListener('pointerdown', tap);
        observer = new IntersectionObserver((entries) => {
            entries.filter((e) => e.isIntersecting).forEach((entry, i) => {
                observer?.unobserve(entry.target);
                entry.target.animate(
                    [{ opacity: 0, transform: 'translateY(28px) scale(.97)' }, { opacity: 1, transform: 'none' }],
                    { duration: 600, delay: i * 90, easing: 'cubic-bezier(.2,.7,.2,1)', fill: 'backwards' },
                );
            });
        });
        // Only what starts below the screen; the top of the page already animates on load.
        document.querySelectorAll('.admin :is(.panel, article, section, details)').forEach((el) => {
            if (el.getBoundingClientRect().top > window.innerHeight) observer?.observe(el);
        });
        // Start wide charts (such as the activity grid) at the newest end.
        document.querySelectorAll('.admin .overflow-x-auto').forEach((el) => (el.scrollLeft = el.scrollWidth));
    });

    onBeforeUnmount(() => {
        document.removeEventListener('pointerdown', tap);
        observer?.disconnect();
    });
}