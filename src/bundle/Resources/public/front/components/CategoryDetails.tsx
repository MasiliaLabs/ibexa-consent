import type { Category, Texts } from '../types/consent.types';

interface CategoryDetailsProps {
    category: Category;
    texts: Texts;
}

/** The tab of a category: what it is, and the table of the cookies it holds (name, provider, purpose, expiry). */
export function CategoryDetails({ category, texts }: CategoryDetailsProps) {
    return (
        <div className="masilia-consent-details">
            <h3 className="masilia-consent-details__title">{category.name}</h3>
            <p className="masilia-consent-details__description">{category.description}</p>
            {category.cookies.length > 0 ? (
                <div className="masilia-consent-details__cookies">
                    <h4 className="masilia-consent-details__subtitle">{texts.cookies_used || 'Cookies used'}</h4>
                    <div className="masilia-consent-details__table">
                        <table>
                            <thead>
                                <tr>
                                    <th>{texts.col_name || 'Name'}</th>
                                    <th>{texts.col_provider || 'Provider'}</th>
                                    <th>{texts.col_purpose || 'Purpose'}</th>
                                    <th>{texts.col_expiry || 'Expiry'}</th>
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
