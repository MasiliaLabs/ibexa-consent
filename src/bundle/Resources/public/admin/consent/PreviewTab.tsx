import React, { useEffect, useMemo, useRef, useState } from 'react';
import type { CSSProperties } from 'react';

import { Button } from '@masilia-admin-kit/ids';
import { Notice } from '@masilia-admin-kit/Notice';
import { Section } from '@masilia-admin-kit/Section';
import { FormStack, Toolbar, ToolbarEnd } from '@masilia-admin-kit/Layout';
import { SegmentedField } from '@masilia-admin-kit/Segmented';
import { ConsentBanner } from '../../front/components/ConsentBanner';
import { PreferencesModal } from '../../front/components/PreferencesModal';
import { ReopenButton } from '../../front/components/ReopenButton';
import { readableOn } from '../../front/state/color';
import { safeAccent } from '../../front/state/tabs';
import type { ConsentConfig, RenderText, TextSlot } from '../../front/types/consent.types';
import { PageBackdrop, PreviewFrame } from './PreviewFrame';
import type { FrameClick, PreviewFrameHandle } from './PreviewFrame';
import { isRequiredSlot, parseSlotKey, previewConfig, slotKey, slotValue } from './preview';
import { SettingsPopover } from './SettingsPopover';
import { slotError, slotLabel, SlotEditor } from './SlotEditor';
import { hasProblem, LanguageSelect, TextsForm } from './Tabs';
import type { TabProps } from './Tabs';
import { t } from './messages';

type View = 'banner' | 'panel' | 'reopen';

const SETTINGS_ID = 'masilia-consent-settings';

/** The width of the editor of a text: it must not run out of the preview. */
const EDITOR_WIDTH = 360;

/** The room an editor needs under a text; with less, it is drawn above. */
const EDITOR_ROOM = 260;

/** The texts that sit in a button, a link or a tab: the keyboard reaches them through that control (Enter opens their editor). */
const IN_A_CONTROL: readonly string[] = ['accept', 'reject', 'customize', 'save', 'overview', 'policy_label'];

interface Editing {
    slot: TextSlot;
    left: number;
    top: number;
    above: boolean;
}

/** What the visitor sees on a page: the banner, the panel, or the button that is left once he has chosen. */
function Stage({ config, view, renderText }: { config: ConsentConfig; view: View; renderText: RenderText }): React.ReactElement {
    const accent = safeAccent(config.style.accent);
    const style = accent === null ? undefined : ({ '--mc-accent': accent, '--mc-accent-fg': readableOn(accent) } as CSSProperties);
    const noop = (): void => undefined;

    return (
        <>
            <PageBackdrop />
            <div className="masilia-consent" data-theme={config.style.theme || 'light'} style={style}>
                <div className="masilia-consent-scope" lang={config.language} dir={config.dir}>
                    {view === 'banner' ? (
                        <ConsentBanner
                            texts={config.texts}
                            position={config.style.position || 'bottom'}
                            layout={config.style.layout || 'card'}
                            emphasis={config.style.emphasis || 'equal'}
                            onAccept={noop}
                            onReject={noop}
                            onCustomize={noop}
                            renderText={renderText}
                        />
                    ) : null}
                    {view === 'panel' ? <PreferencesModal config={config} choices={null} onClose={noop} onSave={noop} renderText={renderText} preview /> : null}
                    {view === 'reopen' && config.style.reopen !== 'none' ? <ReopenButton label={config.texts.manage || 'Cookies'} onClick={noop} /> : null}
                </div>
            </div>
        </>
    );
}

/**
 * The banner and the panel as a visitor gets them, drawn from the document being edited. A click on a text edits it where it is; the
 * settings (position, colours…) open in a window and change the preview as they are set. The form of every text stays below, folded.
 */
export function PreviewTab({ doc, language, problems, disabled, onChange, onLanguage, head }: TabProps & { head: string }): React.ReactElement {
    const [view, setView] = useState<View>('banner');
    const [mobile, setMobile] = useState(false);
    const [settings, setSettings] = useState(false);
    const [editing, setEditing] = useState<Editing | null>(null);
    const container = useRef<HTMLDivElement>(null);
    /** What had the focus when the settings opened: it gets it back when they close */
    const settingsOpener = useRef<HTMLElement | null>(null);
    const handle = useRef<PreviewFrameHandle | null>(null);

    // an editor belongs to a text of a view, a language and a width
    useEffect(() => setEditing(null), [view, language, mobile]);

    const renderText: RenderText = (slot, shown) => {
        const empty = slotValue(doc, language, slot).trim() === '';
        // wrong: the server said so, or a text that is needed is empty
        const invalid = slotError(problems, doc, language, slot) !== undefined || (empty && isRequiredSlot(slot));
        const nested = slot.kind === 'text' && IN_A_CONTROL.includes(slot.key);
        const label = t('slot.edit', { label: slotLabel(slot) }) + (empty ? ` — ${t('slot.empty')}` : '');

        return (
            <span
                data-slot={slotKey(slot)}
                data-empty={empty ? '' : undefined}
                data-invalid={invalid ? '' : undefined}
                // a text in a button is not a control of its own (a control cannot hold one): its button opens the editor
                role={nested ? undefined : 'button'}
                tabIndex={nested ? undefined : 0}
                aria-label={nested ? undefined : label}
                title={label}
            >
                {shown}
            </span>
        );
    };
    const config = useMemo(() => previewConfig(doc, language, (slot) => `‹${slotLabel(slot)}›`), [doc, language]);

    const edit = (click: FrameClick | null): void => {
        const slot = click === null ? null : parseSlotKey(click.key);
        const frame = container.current?.querySelector('iframe');
        if (click === null || slot === null || !frame || container.current === null) {
            setEditing(null);

            return;
        }
        const left = Math.max(0, Math.min(frame.offsetLeft + click.rect.left, container.current.clientWidth - EDITOR_WIDTH - 8));
        // under the text when there is room in the preview, above it otherwise (a banner at the bottom of the page)
        const above = frame.clientHeight - (click.rect.top + click.rect.height) < EDITOR_ROOM && click.rect.top > EDITOR_ROOM / 2;
        setEditing({ slot, left, top: frame.offsetTop + (above ? click.rect.top - 8 : click.rect.top + click.rect.height + 8), above });
    };
    const closeSettings = (): void => {
        setSettings(false);
        settingsOpener.current?.focus();
    };
    const closeEditor = (): void => {
        const slot = editing?.slot;
        setEditing(null);
        if (slot !== undefined) {
            handle.current?.focusSlot(slotKey(slot));
        }
    };

    return (
        <FormStack wide>
            <Toolbar>
                <LanguageSelect doc={doc} language={language} onLanguage={onLanguage} />
                <SegmentedField
                    hideLabel
                    label={t('preview.view')}
                    value={view}
                    options={[{ value: 'banner', label: t('view.banner') }, { value: 'panel', label: t('view.panel') }, { value: 'reopen', label: t('view.reopen') }]}
                    onChange={setView}
                />
                <SegmentedField
                    hideLabel
                    label={t('preview.width')}
                    value={mobile ? 'mobile' : 'desktop'}
                    options={[{ value: 'desktop', label: t('width.desktop') }, { value: 'mobile', label: t('width.mobile') }]}
                    onChange={(value) => setMobile(value === 'mobile')}
                />
                <ToolbarEnd>
                    <Button
                        type="secondary"
                        size="small"
                        icon="settings"
                        extraAria={{ 'aria-expanded': settings, 'aria-controls': SETTINGS_ID }}
                        onClick={() => {
                            settingsOpener.current = settings ? null : (document.activeElement as HTMLElement | null);
                            setSettings((open) => !open);
                        }}
                    >
                        {t('preview.settings')}
                    </Button>
                </ToolbarEnd>
            </Toolbar>
            <Notice>{t('preview.help')}</Notice>
            {view === 'reopen' && doc.policy?.style.reopen === 'none' ? <Notice role="status">{t('preview.reopen_none')}</Notice> : null}
            {head === '' ? (
                <Notice role="status">{t('preview.not_built')}</Notice>
            ) : config === null ? null : (
                <div className="masilia-consent-preview" ref={container}>
                    <PreviewFrame head={head} mobile={mobile} title={t('preview.frame')} onEdit={edit} handle={handle}>
                        <Stage config={config} view={view} renderText={renderText} />
                    </PreviewFrame>
                    {settings ? <SettingsPopover id={SETTINGS_ID} doc={doc} problems={problems} disabled={disabled} onChange={onChange} onClose={closeSettings} /> : null}
                    {editing !== null ? (
                        <SlotEditor slot={editing.slot} doc={doc} language={language} problems={problems} disabled={disabled} left={editing.left} top={editing.top} above={editing.above} onChange={onChange} onClose={closeEditor} />
                    ) : null}
                </div>
            )}
            <Section title={<strong>{t('preview.all_texts')}</strong>} open={hasProblem(problems, 'texts')}>
                <TextsForm doc={doc} language={language} problems={problems} disabled={disabled} onChange={onChange} />
            </Section>
        </FormStack>
    );
}
