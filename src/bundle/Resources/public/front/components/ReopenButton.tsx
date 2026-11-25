import React from 'react';

interface ReopenButtonProps {
    label: string;
    onClick: () => void;
}

/** What is left of the banner once the visitor has chosen: a small button that reopens the panel, so that changing his mind is as easy as choosing. */
export function ReopenButton({ label, onClick }: ReopenButtonProps) {
    return (
        <button type="button" className="masilia-consent-reopen" onClick={onClick} aria-label={label} title={label}>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M12 2a10 10 0 1 0 10 10 4 4 0 0 1-4-4 4 4 0 0 1-4-4 2 2 0 0 0-2-2zM8.5 8a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3zm-1 6.5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3zm6 1a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3z" />
            </svg>
        </button>
    );
}
