import React, { useEffect, useId, useState } from 'react';

import { describedBy, FieldFrame } from '@masilia-admin-kit/Field';
import { Notice } from '@masilia-admin-kit/Notice';
import { accentProblems, parseHex, SWATCHES } from './color';
import { t } from './messages';

/** The controls of the settings of the banner. They are written here because the admin kit has no equivalent yet. */

interface Option<T extends string> {
    value: T;
    label: string;
    /** The longer explanation, as a tooltip */
    title?: string;
}

interface SegmentedProps<T extends string> {
    label: string;
    value: T;
    options: Option<T>[];
    onChange: (value: T) => void;
    disabled?: boolean;
    error?: string;
    /** The label is for assistive technology only (a toolbar says what its buttons are by itself) */
    hideLabel?: boolean;
}

/** A few choices side by side, one picked: radio buttons drawn as a segmented button. */
export function Segmented<T extends string>({ label, value, options, onChange, disabled, error, hideLabel }: SegmentedProps<T>): React.ReactElement {
    const id = useId();

    return (
        <FieldFrame id={id} label={label} group labelHidden={hideLabel} error={error}>
            <div className="masilia-consent-seg">
                {options.map((option) => (
                    <label key={option.value} className={`masilia-consent-seg__item${value === option.value ? ' is-active' : ''}`} title={option.title}>
                        <input type="radio" name={id} value={option.value} checked={value === option.value} disabled={disabled} onChange={() => onChange(option.value)} />
                        <span>{option.label}</span>
                    </label>
                ))}
            </div>
        </FieldFrame>
    );
}

/** Where the banner sits: each choice is a small page with the banner drawn where it will be. */
export function PositionPicker<T extends string>({ label, value, options, onChange, disabled, error }: SegmentedProps<T>): React.ReactElement {
    const id = useId();

    return (
        <FieldFrame id={id} label={label} group error={error}>
            <div className="masilia-consent-pos">
                {options.map((option) => (
                    <label key={option.value} className={`masilia-consent-pos__item${value === option.value ? ' is-active' : ''}`}>
                        <input type="radio" name={id} value={option.value} checked={value === option.value} disabled={disabled} onChange={() => onChange(option.value)} />
                        <span className={`masilia-consent-pos__tile masilia-consent-pos__tile--${option.value}`} aria-hidden="true"><i /></span>
                        <span className="masilia-consent-pos__label">{option.label}</span>
                    </label>
                ))}
            </div>
        </FieldFrame>
    );
}

interface TextAreaFieldProps {
    label: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
    disabled?: boolean;
    rows?: number;
    hint?: string;
}

/** A text over several lines, as the forms of the admin draw it. */
export function TextAreaField({ label, value, onChange, error, disabled, rows = 3, hint }: TextAreaFieldProps): React.ReactElement {
    const id = useId();

    return (
        <FieldFrame id={id} label={label} error={error} hint={hint}>
            <textarea
                id={id}
                className={`ibexa-input ibexa-input--textarea form-control${error !== undefined ? ' is-invalid' : ''}`}
                rows={rows}
                value={value}
                disabled={disabled}
                aria-invalid={error !== undefined}
                aria-describedby={describedBy(id, hint, error)}
                onChange={(event) => onChange(event.target.value)}
            />
        </FieldFrame>
    );
}

interface ColorFieldProps {
    label: string;
    /** #RRGGBB, or empty for the colour of the theme */
    value: string;
    onChange: (value: string) => void;
    /** The theme of the banner: an accent that cannot be read on its background is said */
    theme: string;
    error?: string;
    hint?: string;
    disabled?: boolean;
}

/**
 * The accent colour: the picker of the browser, the #RRGGBB written out (what the server keeps), colours to start from, and a way back to
 * the colour of the theme. Each change is given at once; a text that is not a colour is said and not given.
 */
export function ColorField({ label, value, onChange, theme, error, hint, disabled }: ColorFieldProps): React.ReactElement {
    const id = useId();
    const valid = parseHex(value);
    const [draft, setDraft] = useState(value);
    // the colour changed by another control (the picker, a swatch, the reset): the text follows
    useEffect(() => setDraft(value), [value]);

    const type = (text: string): void => {
        setDraft(text);
        if (text.trim() === '') {
            onChange('');

            return;
        }
        const hex = parseHex(text);
        if (hex !== null) {
            onChange(hex);
        }
    };
    const contrast = valid === null ? null : accentProblems(valid, theme);
    const mistyped = draft.trim() !== '' && parseHex(draft) === null ? t('color.invalid') : undefined;

    return (
        <FieldFrame id={id} label={label} group error={error ?? mistyped} hint={hint}>
            <div className="masilia-consent-color">
                <input
                    type="color"
                    className="masilia-consent-color__picker"
                    aria-label={t('color.pick')}
                    value={(valid ?? '#1A56DB').toLowerCase()}
                    disabled={disabled}
                    onChange={(event) => onChange(event.target.value.toUpperCase())}
                />
                <input
                    id={id}
                    className="ibexa-input ibexa-input--text form-control masilia-consent-color__text"
                    value={draft}
                    placeholder="#1A56DB"
                    spellCheck={false}
                    autoComplete="off"
                    disabled={disabled}
                    aria-label={label}
                    aria-invalid={error !== undefined || mistyped !== undefined}
                    onChange={(event) => type(event.target.value)}
                />
                <button type="button" className="btn ibexa-btn ibexa-btn--ghost ibexa-btn--small" disabled={disabled || value === ''} onClick={() => onChange('')}>{t('color.reset')}</button>
            </div>
            <div className="masilia-consent-swatches" role="group" aria-label={t('color.swatches')}>
                {SWATCHES.map((color) => (
                    <button
                        key={color}
                        type="button"
                        className={`masilia-consent-swatches__item${valid === color ? ' is-active' : ''}`}
                        style={{ background: color }}
                        aria-label={color}
                        title={color}
                        aria-pressed={valid === color}
                        disabled={disabled}
                        onClick={() => onChange(color)}
                    />
                ))}
            </div>
            {contrast?.button === true ? <Notice role="status">{t('color.low_contrast_button')}</Notice> : null}
            {contrast !== null && contrast.background.length > 0 ? <Notice role="status">{t('color.low_contrast', { themes: contrast.background.map((name) => t(`theme.${name}`)).join(' / ') })}</Notice> : null}
        </FieldFrame>
    );
}
