// The sidebar. `ability` hides a group from roles that cannot use it (see
// lib/session.js); the route guard in router.js enforces the same rule.
export const NAV = [
    {
        label: 'Church',
        items: [{ to: '/app', icon: 'dashboard', label: 'Overview' }],
    },
];
