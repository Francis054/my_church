// The sidebar. `ability` hides a group from roles that cannot use it (see
// lib/session.js); the route guard in router.js enforces the same rule.
export const NAV = [
    {
        label: 'Church',
        items: [
            { to: '/app', icon: 'dashboard', label: 'Overview' },
            { to: '/app/members', icon: 'users', label: 'Members' },
            { to: '/app/events', icon: 'calendar', label: 'Events' },
            { to: '/app/announcements', icon: 'speakerphone', label: 'Announcements' },
        ],
    },
    {
        label: 'Giving',
        ability: 'money',
        items: [
            { to: '/app/tithes', icon: 'coin', label: 'Tithes' },
            { to: '/app/dues', icon: 'receipt', label: 'Dues' },
        ],
    },
    {
        label: 'Settings',
        ability: 'settings',
        items: [
            { to: '/app/settings/branding', icon: 'palette', label: 'Branding' },
            { to: '/app/settings/church', icon: 'church', label: 'Church details' },
            { to: '/app/settings/staff', icon: 'shield', label: 'Staff accounts' },
        ],
    },
];
