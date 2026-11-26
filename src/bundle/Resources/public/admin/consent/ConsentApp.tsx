import React, { useCallback, useEffect, useMemo, useRef, useState } from 'react';

import { ConfirmDialog } from '@masilia-admin-kit/ConfirmDialog';
import type { FieldProblem } from '@masilia-admin-kit/http';
import { Button, Tag } from '@masilia-admin-kit/ids';
import { notify } from '@masilia-admin-kit/notify';
import { Notice } from '@masilia-admin-kit/Notice';
import { Spinner } from '@masilia-admin-kit/Spinner';
import { Tabs } from '@masilia-admin-kit/Tabs';
import { apiBase, createApi } from './api';
import { ContextSlot, downloadFile, PreviewMenu, SLOTS } from './ContextActions';
import { isDirty, servicesToCheck } from './doc';
import { t } from './messages';
import { PreviewTab } from './PreviewTab';
import { Providers } from './Providers';
import { CategoriesTab, CookiesTab, LogTab, ServicesTab, StatsTab } from './Tabs';
import type { LogEntry, SiteDocument, StatsData } from './types';

/** What a tab shows when its data could not be loaded. */
function TabError({ message }: { message: string }): React.ReactElement {
    return <div className="ibexa-alert ibexa-alert--error" role="alert">{message === '' ? t('ui.failed') : message}</div>;
}

interface ConsentAppProps {
    /** The address of the `sites` route of the API, as the page's siteaccess builds it */
    sitesUrl: string;
    /** The site this page edits */
    siteId: string;
    /** The list of the policies, to go back to */
    listUrl: string;
    /** The <link> tags of the stylesheet of the banner (empty when it is not built): the preview is drawn with it */
    previewHead?: string;
}

/**
 * The cookies page, laid out as the AI settings page: a header with the state of the policy and its actions, then the tabs (the one
 * card of the page), whose repeated items are sections. It edits the one site of its address; the list is where a site is picked.
 */
export function ConsentApp({ sitesUrl, siteId, listUrl, previewHead = '' }: ConsentAppProps): React.ReactElement {
    const api = useMemo(() => createApi((input, init) => window.fetch(input, init), t('ui.failed'), apiBase(sitesUrl)), [sitesUrl]);
    const [saved, setSaved] = useState<SiteDocument | null>(null);
    const [doc, setDoc] = useState<SiteDocument | null>(null);
    const [problems, setProblems] = useState<FieldProblem[]>([]);
    const [tab, setTab] = useState('appearance');
    const [language, setLanguage] = useState('');
    const [entries, setEntries] = useState<LogEntry[] | null>(null);
    const [loading, setLoading] = useState(true);
    const [failed, setFailed] = useState<string | null>(null);
    const [busy, setBusy] = useState(false);
    const [confirming, setConfirming] = useState(false);
    const [discarding, setDiscarding] = useState(false);
    const [alert, setAlert] = useState<{ title: string; problems: FieldProblem[] } | null>(null);
    const [stats, setStats] = useState<StatsData | null>(null);
    const [statsDays, setStatsDays] = useState(30);
    /** The message of a log or statistics call that failed: shown instead of the tab, never as an empty tab */
    const [tabError, setTabError] = useState<{ tab: string; message: string } | null>(null);
    const [importing, setImporting] = useState<{ file: string; payload: unknown } | null>(null);
    /** What the imported file brought from the environment it was written in (ids of measure…): shown until the policy is published */
    const [toCheck, setToCheck] = useState<string[]>([]);
    const fileInput = useRef<HTMLInputElement>(null);

    const show = useCallback((next: SiteDocument): void => {
        setSaved(next);
        setDoc(next);
        setProblems([]);
        setLanguage((current) => (next.languages.includes(current) ? current : (next.languages[0] ?? '')));
    }, []);

    useEffect(() => {
        setEntries(null);
        void api.read(siteId).then((result) => {
            if (result.ok) {
                show(result.data);
            } else {
                setFailed(result.message);
            }
            setLoading(false);
        });
    }, [api, siteId, show]);

    useEffect(() => {
        if (tab === 'log' && siteId !== '' && saved?.exists === true) {
            setTabError(null);
            void api.log(siteId).then((result) => {
                if (result.ok) {
                    setEntries(result.data.entries);
                } else {
                    setTabError({ tab: 'log', message: result.message });
                }
            });
        }
    }, [api, tab, siteId, saved?.exists]);

    useEffect(() => {
        if (tab === 'stats' && siteId !== '' && saved?.exists === true) {
            setStats(null);
            setTabError(null);
            void api.stats(siteId, statsDays).then((result) => {
                if (result.ok) {
                    setStats(result.data);
                } else {
                    setTabError({ tab: 'stats', message: result.message });
                }
            });
        }
    }, [api, tab, siteId, statsDays, saved?.exists]);

    const chooseFile = async (file: File | undefined): Promise<void> => {
        if (file === undefined) {
            return;
        }
        try {
            setImporting({ file: file.name, payload: JSON.parse(await file.text()) as unknown });
        } catch {
            notify('error', t('import.unreadable'));
        }
    };

    const unsaved = isDirty(saved, doc);
    useEffect(() => {
        if (!unsaved) {
            return undefined;
        }
        const warn = (event: BeforeUnloadEvent): void => {
            event.preventDefault();
            event.returnValue = t('leave.warning');
        };
        window.addEventListener('beforeunload', warn);

        return () => window.removeEventListener('beforeunload', warn);
    }, [unsaved]);

    const run = async (action: () => Promise<{ ok: true; data: SiteDocument } | { ok: false; message: string; problems: FieldProblem[] }>, flash: string, failureTitle?: string, done?: (next: SiteDocument) => void): Promise<void> => {
        setBusy(true);
        const result = await action();
        setBusy(false);
        if (result.ok) {
            show(result.data);
            setAlert(null);
            notify('success', flash);
            done?.(result.data);
        } else {
            setProblems(result.problems);
            setAlert(failureTitle === undefined ? null : { title: failureTitle, problems: result.problems });
            notify('error', result.message);
        }
    };

    if (loading) {
        return <p role="status"><Spinner label={t('ui.loading')} /> {t('ui.loading')}</p>;
    }
    if (failed !== null || doc === null) {
        return <div className="ibexa-alert ibexa-alert--error" role="alert">{failed === null || failed === '' ? t('ui.load_failed') : failed}</div>;
    }

    const canManage = doc.canManage;
    const dirty = isDirty(saved, doc);
    const policy = doc?.policy ?? null;
    const siteName = doc.site.name;
    const tabProps = doc === null ? null : { doc, language, problems, disabled: !canManage || busy, onChange: setDoc, onLanguage: setLanguage };

    const published = doc?.published ?? null;
    const changed = published?.hasChanges === true;
    const state = policy === null
        ? null
        : published === null
            ? <Tag type="warning" size="small">{t('status.draft')}</Tag>
            : (
                <>
                    <Tag type="success" size="small">{t('status.published', { version: published.version })}</Tag>
                    {changed ? <Tag type="warning" size="small">{t('status.changes')}</Tag> : null}
                </>
            );
    // Publishing asks nothing of a policy whose working copy is what is live already.
    const nothingToPublish = published !== null && !changed;

    return (
        <Providers>
            <>
                <p className="masilia-consent-back">
                    <a className="btn ibexa-btn ibexa-btn--ghost ibexa-btn--small" href={listUrl}>← {t('back.list')}</a>
                </p>
                {!doc.hasFront ? <Notice role="status">{t('nofront.notice')}</Notice> : null}
                <section aria-label={siteName}>
                    {/* The header of the kit's tables (same classes) with the state of the policy beside the name: the kit's TableHeader takes a text for its headline */}
                    <div className="ibexa-table-header masilia-kit-table-header--plain">
                        <div className="ibexa-table-header__headline">
                            <span className="masilia-consent-title">{siteName}{state}</span>
                            <Notice>{dirty ? `${t('ui.intro')} · ${t('action.unsaved')}` : t('ui.intro')}</Notice>
                        </div>
                        <div className="ibexa-table-header__actions">
                            {canManage && !doc.exists ? (
                                <Button type="primary" size="small" icon="add" ariaLabel={t('action.create_policy.aria', { name: siteName })} disabled={busy} onClick={() => void run(() => api.init(siteId), t('policy.created'))}>{t('policy.create')}</Button>
                            ) : null}
                        </div>
                    </div>
                    {doc !== null && !doc.exists ? <Notice role="status">{t('policy.none')}</Notice> : null}
                    {toCheck.length > 0 ? (
                        <Notice role="status">
                            <strong>{t('import.check')}</strong>
                            <ul>{toCheck.map((line) => <li key={line}>{line}</li>)}</ul>
                        </Notice>
                    ) : null}
                    {alert !== null && alert.problems.length > 0 ? (
                        <div className="ibexa-alert ibexa-alert--error" role="alert">
                            <strong>{alert.title}</strong>
                            <ul>{alert.problems.map((problem) => <li key={`${problem.path}-${problem.message}`}><code>{problem.path}</code> {problem.message}</li>)}</ul>
                        </div>
                    ) : null}
                </section>
                {/* The actions of the page are in the context menu of the admin, as the pages of the admin have them */}
                {doc.exists ? (
                    <>
                        <ContextSlot id={SLOTS.preview}><PreviewMenu previews={doc.previews} current={language} /></ContextSlot>
                        {canManage ? (
                            <>
                                <ContextSlot id={SLOTS.export}>
                                    <Button type="secondary" onClick={() => downloadFile(api.exportUrl(siteId), `consent-${siteId}.json`)}>{t('action.export')}</Button>
                                </ContextSlot>
                                <ContextSlot id={SLOTS.import}>
                                    <Button type="secondary" disabled={busy} onClick={() => fileInput.current?.click()}>{t('action.import')}</Button>
                                    <input ref={fileInput} type="file" accept="application/json,.json" hidden onChange={(event) => { void chooseFile(event.target.files?.[0]); event.target.value = ''; }} />
                                </ContextSlot>
                                {published !== null && changed ? (
                                    <ContextSlot id={SLOTS.discard}>
                                        <Button type="secondary" disabled={busy} onClick={() => setDiscarding(true)}>{t('action.discard')}</Button>
                                    </ContextSlot>
                                ) : null}
                                <ContextSlot id={SLOTS.save}>
                                    <Button type="secondary" disabled={busy || !dirty} onClick={() => void run(() => api.save(doc), t('flash.saved'))}>
                                        {busy ? t('action.saving') : t('action.save')}
                                    </Button>
                                </ContextSlot>
                                <ContextSlot id={SLOTS.publish}>
                                    <Button type="primary" disabled={busy || dirty || nothingToPublish} title={dirty ? t('publish.unsaved') : nothingToPublish ? t('publish.nothing') : undefined} onClick={() => setConfirming(true)}>
                                        {t('action.publish')}
                                    </Button>
                                </ContextSlot>
                            </>
                        ) : null}
                    </>
                ) : null}
                {doc !== null && doc.exists && tabProps !== null ? (
                    <>
                        <Tabs
                            label={t('tab.label')}
                            active={tab}
                            onChange={setTab}
                            tabs={[
                                { id: 'appearance', label: t('tab.appearance'), content: <PreviewTab {...tabProps} head={previewHead} /> },
                                { id: 'categories', label: t('tab.categories'), content: <CategoriesTab {...tabProps} /> },
                                { id: 'services', label: t('tab.services'), content: <ServicesTab {...tabProps} /> },
                                { id: 'cookies', label: t('tab.cookies'), content: <CookiesTab {...tabProps} /> },
                                { id: 'stats', label: t('tab.stats'), content: tabError?.tab === 'stats' ? <TabError message={tabError.message} /> : <StatsTab doc={doc} language={language} stats={stats} days={statsDays} onDays={setStatsDays} /> },
                                { id: 'log', label: t('tab.log'), content: tabError?.tab === 'log' ? <TabError message={tabError.message} /> : <LogTab entries={entries} /> },
                            ]}
                        />
                    </>
                ) : null}
                {importing !== null ? (
                    <ConfirmDialog
                        title={t('import.confirm.title')}
                        confirmLabel={t('action.import')}
                        cancelLabel={t('action.cancel')}
                        danger
                        busy={busy}
                        onCancel={() => setImporting(null)}
                        onConfirm={() => { const payload = importing.payload; setImporting(null); void run(() => api.import(siteId, payload), t('flash.imported'), t('import.cannot'), (next) => setToCheck(servicesToCheck(next))); }}
                    >
                        {t('import.confirm.body', { file: importing.file })}
                    </ConfirmDialog>
                ) : null}
                {discarding ? (
                    <ConfirmDialog
                        title={t('discard.title')}
                        confirmLabel={t('action.discard')}
                        cancelLabel={t('action.cancel')}
                        danger
                        busy={busy}
                        onCancel={() => setDiscarding(false)}
                        onConfirm={() => { setDiscarding(false); void run(() => api.discard(siteId), t('flash.discarded')); }}
                    >
                        {t('discard.body')}
                    </ConfirmDialog>
                ) : null}
                {confirming ? (
                    <ConfirmDialog
                        title={t('publish.title')}
                        confirmLabel={t('action.publish')}
                        cancelLabel={t('action.cancel')}
                        busy={busy}
                        onCancel={() => setConfirming(false)}
                        onConfirm={() => { setConfirming(false); void run(() => api.publish(siteId), t('flash.published'), t('publish.cannot'), () => setToCheck([])); }}
                    >
                        {policy?.status === 'published' ? t('publish.again') : t('publish.first')}
                    </ConfirmDialog>
                ) : null}
            </>
        </Providers>
    );
}
