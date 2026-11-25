import React from 'react';

import type { Category, RenderText, Texts } from '../types/consent.types';
import { plainText } from './slots';

interface CategoryDetailsProps {
    category: Category;
    texts: Texts;
    renderText?: RenderText;
}

/** The tab of a category: what it is, and the table of the cookies it holds (name, provider, purpose, expiry). */
export function CategoryDetails({ category, texts, renderText = plainText }: CategoryDetailsProps) {
    const text = (key: keyof Texts, fallback: string): React.ReactNode => renderText({ kind: 'text', key }, texts[key] || fallback);

    return (
        <div className="masilia-consent-details">
            <h3 className="masilia-consent-details__title">{renderText({ kind: 'category', id: category.id, key: 'name' }, category.name)}</h3>
            <p className="masilia-consent-details__description">{renderText({ kind: 'category', id: category.id, key: 'description' }, category.description)}</p>
            {category.cookies.length > 0 ? (
                <div className="masilia-consent-details__cookies">
                    <h4 className="masilia-consent-details__subtitle">{text('cookies_used', 'Cookies used')}</h4>
                    <div className="masilia-consent-details__table">
                        <table>
                            <thead>
                                <tr>
                                    <th>{text('col_name', 'Name')}</th>
                                    <th>{text('col_provider', 'Provider')}</th>
                                    <th>{text('col_purpose', 'Purpose')}</th>
                                    <th>{text('col_expiry', 'Expiry')}</th>
                                </tr>
                            </thead>
                            <tbody>
                                {category.cookies.map((cookie, index) => (
                                    <tr key={`${cookie.provider}:${cookie.name}:${index}`}>
                                        <td><code>{cookie.name}</code></td>
                                        <td>{cookie.provider}</td>
                                        <td>{cookie.purpose}</td>
                                        <td>{cookie.expiry}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                </div>
            ) : null}
        </div>
    );
}
