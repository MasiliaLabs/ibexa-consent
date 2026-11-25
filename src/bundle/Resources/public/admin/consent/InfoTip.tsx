import React from 'react';

import { IconSvg } from '@masilia-admin-kit/IconSvg';

interface InfoTipProps {
    /** The explanation: shown on hover and on focus, and its accessible name */
    text: string;
    /** `false` inside a control (a section header is a button: a control cannot hold another): hover only, the text is part of the name of that control */
    focusable?: boolean;
}

/** A small information icon that explains something in a tooltip, for what would otherwise sit under a name as a line of grey text. */
export function InfoTip({ text, focusable = true }: InfoTipProps): React.ReactElement {
    const icon = <IconSvg name="about-info" size="small" />;

    return focusable ? (
        <button type="button" className="masilia-consent-infotip" data-tip={text} aria-label={text}>{icon}</button>
    ) : (
        <span className="masilia-consent-infotip" data-tip={text} role="img" aria-label={text}>{icon}</span>
    );
}
