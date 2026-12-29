// The three staff roles, in plain words.
export const ROLES = [
    {
        value: 'admin',
        label: 'Admin',
        can: 'Everything: settings, branding, staff accounts, members, giving and events.',
    },
    { value: 'treasurer', label: 'Treasurer', can: 'Records tithes and dues, and can look up members.' },
    { value: 'secretary', label: 'Secretary', can: 'Keeps members, events and announcements. Cannot see money.' },
];

export const roleOf = (user) => ROLES.find((role) => role.value === user.role);
