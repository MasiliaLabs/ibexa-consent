import React, { useEffect, useMemo, useState } from 'react';

import { CapsTag } from '@masilia-admin-kit/CapsTag';
import { ExternalLink } from '@masilia-admin-kit/ExternalLink';
import { FilterCard, FilterSelect } from '@masilia-admin-kit/FilterCard';
import { Button, Tag } from '@masilia-admin-kit/ids';
import { notify } from '@masilia-admin-kit/notify';
import { SearchInput } from '@masilia-admin-kit/SearchInput';
import { Spinner } from '@masilia-admin-kit/Spinner';
import { DataTable, TableHeader } from '@masilia-admin-kit/Table';
import type { Column } from '@masilia-admin-kit/Table';
import { InfoTip } from '@masilia-admin-kit/InfoTip';
import { Inline, Muted } from '@masilia-admin-kit/Layout';
import { AdminProviders } from '@masilia-admin-kit/AdminProviders';
import { Alert } from '@masilia-admin-kit/Alert';
import { LinkButton } from '@masilia-admin-kit/LinkButton';
import { apiBase, createApi } from './api';
import { t } from './messages';
import { matches, rowStatus, ROW_STATUSES, ROW_TONES, sortRows } from './rows';
import type { RowStatus } from './rows';
import type { SiteRow } from './types';

interface ConsentListProps {
    /** The address of the `sites` route of the API, as the page's siteaccess builds it */
    sitesUrl: string;
}

/** What a row says of the policy: no policy, a draft, what is live and whether it has changes not published. */
function PolicyState({ row }: { row: SiteRow }): React.ReactElement {
    const status = rowStatus(row);
    if (status === 'none' || status === 'draft') {
        return <Tag type={ROW_TONES[status]} size="small">{t(`rowstatus.${status}`)}</Tag>;
    }

    return (
        <Inline>
            <Tag type="success" size="small">{t('status.published', { version: row.published?.version ?? 0 })}</Tag>
            {status === 'changes' ? <Tag type="warning" size="small">{t('status.changes')}</Tag> : null}
        </Inline>
    );
}

/**
 * The cookie policies of the sites the roles of the user let him see, one line each: where the site is served (each address with the
 * language it serves), where the policy stands. The server already left out the sites he may not see; a search and a filter narrow the rest. A line opens the editor
 * of its site; a site without a policy gets one from here when the role may manage it.
 */
export function ConsentList({ sitesUrl }: ConsentListProps): React.ReactElement {
    const api = useMemo(() => createApi((input, init) => window.fetch(input, init), t('ui.failed'), apiBase(sitesUrl)), [sitesUrl]);
    const [rows, setRows] = useState<SiteRow[] | null>(null);
    const [failed, setFailed] = useState<string | null>(null);
    const [query, setQuery] = useState('');
    const [status, setStatus] = useState<RowStatus | ''>('');
    const [creating, setCreating] = useState('');

    useEffect(() => {
        void api.sites().then((result) => (result.ok ? setRows(result.data.sites) : setFailed(result.message)));
    }, [api]);

    const shown = useMemo(() => sortRows(matches(rows ?? [], query, status)), [rows, query, status]);

    if (failed !== null) {
        return <Alert type="error" title={failed === '' ? t('ui.load_failed') : failed} />;
    }
    if (rows === null) {
        return <p role="status"><Spinner label={t('ui.loading')} /> {t('ui.loading')}</p>;
    }

    const create = async (row: SiteRow): Promise<void> => {
        setCreating(row.identifier);
        const result = await api.init(row.identifier);
        if (result.ok) {
            window.location.assign(row.editUrl);

            return;
        }
        setCreating('');
        notify('error', result.message);
    };

    const columns: Column<SiteRow>[] = [
        {
            key: 'site',
            header: t('column.site'),
            render: (row) => (
                <>
                    <a href={row.editUrl}><strong>{row.name}</strong></a>
                    <br />
                    <Muted>{row.identifier}</Muted>
                    {row.siteStatus !== 'active' ? <> <Tag type="neutral" size="small">{t('row.site_inactive')}</Tag></> : null}
                </>
            ),
        },
        {
            key: 'fronts',
            header: t('column.fronts'),
            render: (row) => (row.hasFront ? row.hosts.map((front) => {
                const shown = front.url.replace(/^https?:\/\//, '');

                return (
                    <div key={front.url + front.language}>
                        <Inline>
                            {row.siteStatus === 'active' ? <ExternalLink href={front.url} label={t('row.open_front')}>{shown}</ExternalLink> : <Muted>{shown}</Muted>}
                            <CapsTag type="neutral" size="small">{front.language.toUpperCase()}</CapsTag>
                        </Inline>
                    </div>
                );
            }) : (
                <Inline>
                    <Tag type="warning" size="small">{t('row.no_front')}</Tag>
                    <InfoTip text={t('row.no_front.tip')} />
                </Inline>
            )),
        },
        { key: 'policy', header: t('column.policy'), render: (row) => <PolicyState row={row} /> },
        { key: 'services', header: t('column.services'), render: (row) => (row.policy.exists ? String(row.services) : '—') },
        {
            key: 'published',
            header: t('column.published'),
            render: (row) => (row.published === null ? '—' : new Date(row.published.at).toLocaleDateString(document.documentElement.lang || undefined)),
        },
        {
            key: 'actions',
            header: <span className="masilia-kit-sr-only">{t('column.actions')}</span>,
            actions: true,
            render: (row) => (!row.policy.exists && row.canManage ? (
                <Button type="primary" size="small" icon={creating === row.identifier ? undefined : 'add'} ariaLabel={t('action.create_policy.aria', { name: row.name })} disabled={creating !== ''} onClick={() => void create(row)}>
                    {creating === row.identifier ? t('action.saving') : t('action.create_policy')}
                </Button>
            ) : (
                <LinkButton href={row.editUrl} size="small" ariaLabel={`${row.canManage ? t('action.edit') : t('action.view')}: ${row.name}`}>
                    {row.canManage ? t('action.edit') : t('action.view')}
                </LinkButton>
            )),
        },
    ];

    return (
        <AdminProviders t={t}>
            <section className="masilia-consent-list">
                <FilterCard search={<SearchInput value={query} onChange={setQuery} placeholder={t('list.search')} clearLabel={t('list.search.clear')} />}>
                    <FilterSelect
                        label={t('column.policy')}
                        value={status}
                        onChange={(value) => setStatus(value as RowStatus | '')}
                        emptyLabel={t('list.filter.all')}
                        options={ROW_STATUSES.map((s) => ({ value: s, label: t(`rowstatus.${s}`) }))}
                    />
                </FilterCard>
                <TableHeader headline={t('list.title')} count={shown.length} notice={t('ui.intro')} />
                <DataTable
                    columns={columns}
                    rows={shown}
                    label={t('list.title')}
                    rowKey={(row) => row.identifier}
                    empty={rows.length === 0 ? { info: t('list.empty') } : { info: t('list.none_found') }}
                />
            </section>
        </AdminProviders>
    );
}
