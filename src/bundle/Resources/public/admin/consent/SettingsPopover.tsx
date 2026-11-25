import React, { useEffect, useRef } from 'react';

import { TextField } from '@masilia-admin-kit/Field';
import { messageFor } from '@masilia-admin-kit/http';
import type { FieldProblem } from '@masilia-admin-kit/http';
import { IconButton } from '@masilia-admin-kit/IconButton';
import { ColorField, PositionPicker, Segmented } from './controls';
import { EMPHASES, LAYOUTS, POSITIONS, REOPENS, setPolicyField, setStyle, THEMES } from './doc';
import { t } from './messages';
import type { SiteDocument } from './types';

interface SettingsPopoverProps {
    id: string;
    doc: SiteDocument;
    problems: FieldProblem[];
    disabled: boolean;
    onChange: (doc: SiteDocument) => void;
    onClose: () => void;
}

/**
 * The settings of the banner, in a window that leaves the preview free: each choice is in the preview as soon as it is made (it still
 * has to be saved and published, like a text). The colour is picked here; the name of the cookie and its duration are here too.
 */
export function SettingsPopover({ id, doc, problems, disabled, onChange, onClose }: SettingsPopoverProps): React.ReactElement | null {
    const box = useRef<HTMLElement>(null);
    // the window takes the focus when it opens: its first choice
    useEffect(() => box.current?.querySelector<HTMLElement>('input:checked, input, button')?.focus(), []);
    const policy = doc.policy;
    if (policy === null) {
        return null;
    }
    const style = policy.style;

    return (
        <aside
            ref={box}
            id={id}
            className="masilia-consent-settings"
            role="dialog"
            aria-label={t('settings.title')}
            onKeyDown={(event) => {
                if (event.key === 'Escape') {
                    event.stopPropagation();
                    onClose();
                }
            }}
        >
            <header className="masilia-consent-settings__header">
                <strong>{t('settings.title')}</strong>
                <IconButton icon="discard" label={t('settings.close')} onClick={onClose} />
            </header>
            <div className="masilia-consent-settings__body">
                <PositionPicker
                    label={t('style.position')}
                    value={style.position}
                    options={POSITIONS.map((value) => ({ value, label: t(`pos.${value}`) }))}
                    disabled={disabled}
                    error={messageFor(problems, 'policy.style.position')}
                    onChange={(value) => onChange(setStyle(doc, 'position', value))}
                />
                <Segmented
                    label={t('style.layout')}
                    value={style.layout}
                    options={LAYOUTS.map((value) => ({ value, label: t(`layout.${value}`) }))}
                    disabled={disabled}
                    error={messageFor(problems, 'policy.style.layout')}
                    onChange={(value) => onChange(setStyle(doc, 'layout', value))}
                />
                <Segmented
                    label={t('style.theme')}
                    value={style.theme}
                    options={THEMES.map((value) => ({ value, label: t(`theme.${value}.short`), title: t(`theme.${value}`) }))}
                    disabled={disabled}
                    error={messageFor(problems, 'policy.style.theme')}
                    onChange={(value) => onChange(setStyle(doc, 'theme', value))}
                />
                <ColorField
                    label={t('style.accent')}
                    value={style.accent}
                    theme={style.theme}
                    hint={t('style.accent.hint')}
                    disabled={disabled}
                    error={messageFor(problems, 'policy.style.accent')}
                    onChange={(value) => onChange(setStyle(doc, 'accent', value))}
                />
                <Segmented
                    label={t('style.emphasis')}
                    value={style.emphasis}
                    options={EMPHASES.map((value) => ({ value, label: t(`emphasis.${value}.short`), title: t(`emphasis.${value}`) }))}
                    disabled={disabled}
                    error={messageFor(problems, 'policy.style.emphasis')}
                    onChange={(value) => onChange(setStyle(doc, 'emphasis', value))}
                />
                <Segmented
                    label={t('style.reopen')}
                    value={style.reopen}
                    options={REOPENS.map((value) => ({ value, label: t(`reopen.${value}.short`), title: t(`reopen.${value}`) }))}
                    disabled={disabled}
                    error={messageFor(problems, 'policy.style.reopen')}
                    onChange={(value) => onChange(setStyle(doc, 'reopen', value))}
                />
                <div className="masilia-consent-settings__group">
                    <strong>{t('settings.cookie')}</strong>
                    <TextField
                        label={t('style.retention')}
                        type="number"
                        min="1"
                        max="730"
                        value={String(policy.retentionDays)}
                        hint={t('style.retention.hint')}
                        disabled={disabled}
                        error={messageFor(problems, 'policy.retentionDays')}
                        onChange={(value) => onChange(setPolicyField(doc, 'retentionDays', value))}
                    />
                    <TextField
                        label={t('style.cookie_name')}
                        value={policy.cookieName}
                        disabled={disabled}
                        error={messageFor(problems, 'policy.cookieName')}
                        onChange={(value) => onChange(setPolicyField(doc, 'cookieName', value))}
                    />
                </div>
            </div>
        </aside>
    );
}
