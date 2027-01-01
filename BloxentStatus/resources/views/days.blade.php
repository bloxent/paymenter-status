{{-- The look of the bars and states, for both pages. --}}
    <style>
        .bx-state.is-work { --bx-dot: var(--color-info, var(--color-primary)); }
        .bx-days { display: flex; gap: 2px; height: 1.75rem; }
        .bx-days > i { flex: 1; min-width: 0; border-radius: 2px; background: var(--bx-in); }
        .bx-days > .is-good { background: var(--color-success); } .bx-days > .is-wait { background: var(--color-warning); } .bx-days > .is-bad { background: var(--color-error); }
        @media (max-width: 40rem) { .bx-days > :nth-child(-n+45) { display: none; } }
        .bx .bx-now { font-size: clamp(1.15rem, 1rem + .8vw, 1.5rem); font-weight: 600; } .bx-now::before { width: .8rem; height: .8rem; }
    </style>
