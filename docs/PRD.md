# SixScope v2 product requirements

| Field | Value |
| --- | --- |
| Status | Approved for implementation |
| Date | 2026-12-15 |
| Owner | Elbert Tany |
| Supersedes | The specification in [README.md](../README.md), sections 1 to 7 |
| Vocabulary | [GLOSSARY.md](../GLOSSARY.md). Every capitalized domain term in this document is defined there. |

## 1. Summary

SixScope v2 turns the current LQ45 stock screener into a private market terminal for the Indonesia Stock Exchange (IDX). It shows delayed prices for every listed stock, the ratios and statements behind each price, the news and corporate events that move each stock, and the owner's own watchlist, portfolio, and alerts. The model is a Bloomberg terminal scaled down to one person and a few invited users, built only on free data sources.

v2 is the next version of the existing app, not a rewrite. It keeps the stack (Laravel 13, Livewire 4, Tailwind CSS 4, SQLite, Fortify, Chart.js) and every existing feature: Screener, Stock page, Compare, Watchlist, and Saved Screens. It adds new features, replaces the layout, and formalizes the domain definitions.

## 2. Goals and non-goals

### 2.1 Goals

1. Show the state of the whole IDX market on one Overview page, refreshed every 15 minutes during trading sessions.
2. For any listed stock, show its valuation, profitability, growth, financial health, dividends, ownership, and statements, plus how its ratios compare with its peers and with its own history.
3. Tag news and corporate events to the stocks they affect.
4. Track the owner's holdings and alert the owner in the app when a condition on a watched stock is met.
5. Use only free data sources, behind interfaces that let a paid source replace any one of them later.

### 2.2 Non-goals

- Real-time data. Prices are delayed, and every price shows its As Of time.
- Order execution or any connection to a broker.
- Public access, self-registration, or commercial use.
- Hosting and deployment. v2 targets the local dev server (`composer run dev`). Where it runs later is a separate decision.
- Mobile layouts. v2 is desktop only, with a minimum supported width of 1280 px.
- Data behind the IDX Cloudflare block, manual imports, or scraping that bypasses bot protection. Fields without a free automated source are Pending Source (section 11).
- Investment advice. The disclaimer "For research purposes only. Not investment advice." stays in the footer.

## 3. Users and access

SixScope v2 is private. It has one owner and a few invited users.

| Role | Can do |
| --- | --- |
| Admin | Everything a Member can do, plus invite and deactivate users, change roles, add tickers to the Universe, view sync status, and start a sync by hand. |
| Member | Use every page, and own a personal watchlist, portfolios, alerts, saved screens, and settings. |

Access rules:

- AUTH-1. Every page except login, password reset, and invite acceptance must require login. Guests see the login page.
- AUTH-2. Public registration must be off. Remove the Fortify registration feature and the `/register` route.
- AUTH-3. An Admin creates an account by sending an Invite. An Invite is a single-use link that expires after 7 days and carries the role to grant. The invitee sets a name and password on the invite page.
- AUTH-4. `php artisan users:invite {email} {--role=member}` must create an Invite from the shell and print the link. Mail goes to the log driver in dev, so the printed link is the delivery path.
- AUTH-5. `php artisan users:create-admin` must create the first Admin interactively. This command is the bootstrap path for a fresh database.
- AUTH-6. An Admin can deactivate a user. A deactivated user cannot log in, and their open sessions end.
- AUTH-7. Password reset stays. Minimum password length stays 8.
- AUTH-8 (should). Admins can turn on two-factor login through Fortify's two-factor feature.
- AUTH-9. Remove guest behavior that exists today: guest Compare and the pending-watchlist flow (`app/Listeners/AddPendingWatchlistStock.php`).

## 4. Delivery phases

Each phase ships a usable app. Later phases depend on the data that phase 2 adds.

| Phase | Name | Contents | Exit criteria |
| --- | --- | --- | --- |
| 0 | Verification spike | TradingView widget check and Yahoo delay measurement (section 10) | Section 10 results recorded in this document |
| 1 | Foundation | New layout and theme, invite-only auth, English and Indonesian UI, full Universe, 15-minute quote sync, demo provider removed | Section 13.1 |
| 2 | Data | Extended fundamentals, statements, ownership, valuation context, corporate events, Screener on new metrics | Section 13.2 |
| 3 | News | RSS ingestion, ticker tagging, News page and Stock page news | Section 13.3 |
| 4 | Tools | Portfolio, alerts, calendar, Markets page with sector heatmap, full Overview | Section 13.4 |
| 5 | AI commentary | LLM summaries of news and results per stock. Specified in a later PRD. | Not in scope here |

## 5. Functional requirements

Requirement IDs are stable. "Must" is required for the phase. "Should" is required unless the phase finds a blocking cost, which is then recorded in this document.

### 5.1 Layout and navigation (phase 1)

The layout follows the owner's reference design: a fixed left sidebar, a top bar, and content in rounded cards.

- NAV-1. The sidebar must show the SixScope logo and wordmark, a collapse toggle, and these groups:

  | Group | Items |
  | --- | --- |
  | Main | Overview, Markets, Screener, Compare |
  | Mine | Watchlist, Portfolio, Alerts |
  | Info | News, Calendar |
  | Footer | Settings, Admin (Admin role only), language switcher |

- NAV-2. The collapsed sidebar shows icons only and keeps the language switcher reachable. The collapse state is stored per browser.
- NAV-3. The top bar must show the page title, a breadcrumb, Global Search, the alert bell with an unread count, and the user menu (name, role, Settings, Logout).
- NAV-4. A Stock page opens from Global Search, from any ticker link, or by URL (`/stocks/{ticker}`). It is not a sidebar item.
- NAV-5. The footer of the content area must show the disclaimer and the latest As Of time for quotes.
- NAV-6. The Home route (`/`) becomes the Overview page.

### 5.2 Localization (phase 1)

- I18N-1. Every UI string must come from translation files for English (`en`) and Indonesian (`id`). English is the default.
- I18N-2. Each user picks a language in the sidebar language switcher or in Settings. The choice is saved on the user record and applies on every device.
- I18N-3. Number, currency, and date formats must follow the language:

  | Value | English | Indonesian |
  | --- | --- | --- |
  | Price | `Rp 9,875` | `Rp 9.875` |
  | Decimal | `12.5%` | `12,5%` |
  | Trillion | `Rp 1,234.5T` | `Rp 1.234,5 T` |
  | Billion | `Rp 850.2B` | `Rp 850,2 M` |
  | Million | `Rp 12.3M` | `Rp 12,3 jt` |
  | Date | `15 Dec 2026` | `15 Des 2026` |

  "M" means billion (*miliar*) in Indonesian and million in English. One formatter must produce every amount so the two cannot drift.
- I18N-4. News headlines and snippets stay in their original language. They are never translated.

### 5.3 Universe and market data (phase 1, extended in phase 2)

- DATA-1. The Universe is every stock in `https://raw.githubusercontent.com/fzn0x/idx/main/data/universe.csv` (955 issuers as of 2026-12-15) plus every ticker an Admin adds. It replaces the hand-edited list in `config/universe.php`.
- DATA-2. The universe sync runs weekly. It adds new tickers and never deletes a stock. A ticker missing from the source is flagged Inactive and kept, along with its history.
- DATA-3. An Admin can add a ticker by code. SixScope checks the code against Yahoo (`{TICKER}.JK`) and rejects codes Yahoo does not know.
- DATA-4. LQ45 membership stays a hand-edited list in config. It becomes a Screener filter and a badge, not the Universe. IDX30 and IDX80 membership are Pending Source.
- DATA-5. Sector and industry come from Yahoo (`summaryProfile.sector`, `summaryProfile.industry`). IDX-IC classification is Pending Source.
- DATA-6. The Quote sync must refresh every stock in the Universe every 15 minutes from 09:00 to 16:15 WIB on Trading Days. It uses the batched Yahoo quote endpoint at 50 symbols per request.
- DATA-7. The daily sync must run at 16:30 WIB on Trading Days. It stores the day's OHLCV bar for every stock and index and records dividend and split events.
- DATA-8. The fundamentals sync must run at 19:00 WIB on Trading Days. It refreshes Ratios, statements, ownership percentages, and upcoming earnings and ex-dividend dates. It also writes the Ratio Snapshot (section 5.6).
- DATA-9. Trading Days come from `https://raw.githubusercontent.com/fzn0x/idx/main/data/holidays.csv`, refreshed weekly. A weekday with no Yahoo bar after the daily sync is also recorded as a non-trading day.
- DATA-10. Every page reads from the local database. No page calls a data provider while it renders. This rule exists today and stays.
- DATA-11. Every price and Ratio shown must carry its As Of time, displayed as "As of 14:15 WIB · delayed". The UI must never call data "live" or "real-time".
- DATA-12. When a provider fails or returns HTTP 429, the sync must keep the previous data, back off (1 min, 5 min, 15 min, then skip until the next scheduled run), and record the failure for the Admin sync-status page.
- DATA-13. Remove `DemoStockDataProvider`. Yahoo becomes the only and default price provider. Tests use recorded Yahoo responses through `Http::fake` and never call the network.
- DATA-14. `composer run dev` must also run the scheduler so syncs happen in dev without a separate command.
- DATA-15. Each Quote sync must also store one Intraday Point (price, cumulative volume, As Of time) per stock and per index. Intraday Points older than 5 Trading Days are deleted after the daily sync.

### 5.4 Overview page (phase 1, completed in phase 4)

The Overview page shows these cards:

| Card | Content | Phase |
| --- | --- | --- |
| Index | IHSG chart (SixScope chart, today and 1M) with the IHSG and LQ45 levels and changes | 1 |
| Breadth | Advancers, decliners, and unchanged counts across the Universe | 1 |
| Movers | Top 5 gainers, top 5 losers, and top 5 most active by traded value | 1 |
| Watchlist | Up to 8 Watchlist stocks with price and Price Change | 1 |
| Heatmap | Sector heatmap thumbnail linking to Markets | 4 |
| Portfolio | Total value, today's P/L, and total unrealized P/L across portfolios | 4 |
| News | Latest 6 news items, Watchlist stocks first | 3 |
| Upcoming | Events in the next 7 days: ex-dividend dates, earnings dates, and IDX holidays | 2 |

- OV-1. Cards for features not yet built must not appear.
- OV-2. Each card links to its full page.

### 5.5 Markets page (phase 4)

- MKT-1. Show index cards for IHSG and LQ45 with a SixScope Price Chart (CHART-1) for the selected index.
- MKT-2. Show a sector heatmap. Each tile is one stock, grouped by sector, sized by Market Cap, and colored by today's Price Change. Clicking a tile opens the Stock page. SixScope renders the heatmap from its own Quote data so it does not depend on TradingView IDX support.
- MKT-3. Show a sector table: each sector's market-cap-weighted Price Change, Advancers and Decliners, and median P/E and PBV.
- MKT-4. Show the top 10 by traded value and by volume relative to the 3-month average volume.

### 5.6 Stock page (phase 1 layout, phase 2 data)

The Stock page has a header and five tabs.

- STK-1. The header must show the ticker, name, sector, industry, LQ45 badge, price, Price Change, As Of time, the Watchlist button, and an "Add alert" button.
- STK-2. **Overview tab.** Show the SixScope Price Chart (CHART-1) for the stock. Below the chart, show the key stats grid (STK-3) and the company description.
- STK-2a. **Technical analysis tab.** Show the TradingView Advanced Chart widget for `IDX:{TICKER}` with the daily interval, for its indicators and drawing tools. The tab states that TradingView shows IDX data as of the previous Trading Day's close (section 14.2).
- STK-3. **Key stats.** Show these Ratios, grouped:

  | Group | Ratios | Yahoo source |
  | --- | --- | --- |
  | Valuation | P/E, PBV, P/S, EV/EBITDA, Earnings Yield | `trailingPE`, `priceToBook`, `priceToSalesTrailing12Months`, `enterpriseToEbitda`, derived |
  | Per share | EPS, BVPS, DPS | `trailingEps`, `bookValue`, `trailingAnnualDividendRate` |
  | Profitability | ROE, ROA, gross margin, operating margin, net margin | `returnOnEquity`, `returnOnAssets`, `grossMargins`, `operatingMargins`, `profitMargins` |
  | Growth | Revenue Growth (YoY), Earnings Growth (YoY), net income 3-year CAGR | `revenueGrowth`, `earningsGrowth`, derived from annual net income |
  | Financial health | DER, current ratio, total debt, total cash | `debtToEquity`, `currentRatio`, `totalDebt`, `totalCash` |
  | Dividend | Dividend Yield, payout ratio, last ex-dividend date | `dividendYield`, `payoutRatio`, `exDividendDate` |
  | Trading | Open, high, low, volume, traded value, 52-week range, 3-month average volume, beta, Market Cap, shares outstanding, float shares | chart and quote fields |

- STK-4. DER, current ratio, and EV/EBITDA show "N/A for banks" when the stock's industry is a bank. These ratios do not apply to banks. Bank-specific ratios (NIM, CAR, NPL, LDR) are Pending Source.
- STK-5. **Valuation tab.** For P/E, PBV, P/S, ROE, and Dividend Yield, show:
  - the stock's value
  - the Peer Group median and the stock's percentile in its Peer Group, as a sentence such as "PBV 1.2×. Lower than 80% of Banks (14 stocks)."
  - a band chart of the stock's own history: minimum, maximum, median, and today
- STK-6. History bands start from what Yahoo provides and grow from Ratio Snapshots:
  - P/E: up to 4 years, from annual net income per share against daily closes
  - PBV: up to 5 quarters, from quarterly equity per share against daily closes
  - every Ratio: one Ratio Snapshot per Trading Day from launch, so bands reach 5 years over time

  The chart states how many years of history it covers.
- STK-7. **Financials tab.** Show the income statement, balance sheet, and cash flow statement in quarterly view (latest 4 quarters) and annual view (net income, total assets, and equity for 4 years). Unavailable rows and periods show "N/A". Revenue CAGR is Pending Source.
- STK-8. **Ownership tab.** Show the insider %, institutional %, institutional float %, and institution count from Yahoo `majorHoldersBreakdown`. Show free float as float shares divided by shares outstanding. Holders above 5%, the foreign versus domestic split, and KSEI investor-type data are Pending Source, and the tab says so.
- STK-9. **Dividends tab.** Show the dividend history from Yahoo chart events (ex-date and amount per share, up to 5 years), the trailing yield, the payout ratio, and the next ex-dividend date when Yahoo has one. Payment dates are Pending Source.
- STK-10. **News tab** (phase 3). Show news tagged to the stock, newest first.

### 5.6a Price Chart (phase 1)

TradingView widgets show IDX data only as of the previous Trading Day's close (section 14.2). SixScope therefore draws its own price charts from stored data so that charts and numbers agree.

- CHART-1. The Price Chart is a Chart.js chart with ranges 1D, 1W, 1M, 3M, 6M, 1Y, and 5Y. The default is 1D during a Session and 1M otherwise.
- CHART-2. The 1D range draws the current Trading Day from Intraday Points (DATA-15). The 1W range uses Intraday Points for the last 5 Trading Days. Longer ranges use daily closes.
- CHART-3. The chart shows the As Of time of its last point and marks the previous close with a dashed line on the 1D range.
- CHART-4. Ranges with no data are disabled, as today.

### 5.7 Screener (phase 1 kept, phase 2 extended)

- SCR-1. Keep the existing Screener behavior: Filters, search, sort, reset, and Saved Screens.
- SCR-2. Every numeric Ratio in STK-3 must be available as a Filter and as a sort column.
- SCR-3. Add these Filters: sector, industry, and LQ45 membership.
- SCR-4. Add a column picker. The chosen columns are saved with a Saved Screen.
- SCR-5. Missing values keep today's rule: shown as "N/A", never treated as zero, and failing any active Filter on that Ratio.
- SCR-6. Results page at 50 rows. The Universe is about 955 stocks, so showing every row at once is not acceptable.

### 5.8 Compare (phase 1 kept, phase 2 extended)

- CMP-1. Keep the existing Compare behavior: 2 to 5 stocks with state in the URL (`/compare?symbols=BBCA,BBRI`). Compare now requires login.
- CMP-2. Compare covers every Ratio in STK-3 and highlights the best value in each row where "best" is defined: lowest for P/E, PBV, P/S, EV/EBITDA, and DER, and highest for the rest.
- CMP-3. Add a normalized price chart that rebases each stock to 100 at the start of the range.

### 5.9 Watchlist (phase 1)

- WL-1. Keep the existing Watchlist: one per user, each stock at most once.
- WL-2. Show price, Price Change, As Of time, P/E, PBV, Dividend Yield, and the next event date for each stock.

### 5.10 Portfolio (phase 4)

- PF-1. A user can create several Portfolios, each with a name and fee rates. The default buy fee is 0.15% and the default sell fee is 0.25%. The user can edit both.
- PF-2. A user records Transactions: buy or sell, date, ticker, number of Lots, price per share, and an optional fee override. One Lot is 100 shares.
- PF-3. A sell larger than the current holding must be rejected.
- PF-4. SixScope computes per holding: shares, Average Cost (the average-cost method), market value, unrealized P/L, realized P/L, and dividends received. A buy updates Average Cost, and a sell leaves it unchanged.
- PF-5. When a stock in a Portfolio goes ex-dividend, SixScope records a Dividend entry for the shares held at the close of the day before the ex-date. The entry is marked Expected because Yahoo has no payment date. It applies a 10% withholding tax by default, which the user can change per Portfolio. The user can edit or delete the entry.
- PF-6. The Portfolio page shows totals, holdings, transaction history, and a portfolio value chart built from daily closes.

### 5.11 Alerts (phase 4)

- ALT-1. A user creates Alerts on any stock in the Universe. The Alert types are:

  | Type | Condition |
  | --- | --- |
  | Price above | Last price is greater than or equal to the target |
  | Price below | Last price is less than or equal to the target |
  | Daily move | The absolute value of today's Price Change % is greater than or equal to the threshold |
  | Volume spike | Today's volume is greater than or equal to N × the 3-month average volume |
  | Ex-dividend soon | The next ex-dividend date is within N days |
  | News | A new news item is tagged to the stock |

- ALT-2. SixScope checks Alerts after every Quote sync, and checks News alerts after every news sync.
- ALT-3. A triggered Alert creates an in-app Notification. The bell in the top bar shows the unread count, and its dropdown lists the 20 latest Notifications.
- ALT-4. Price above, Price below, and Ex-dividend soon fire once and then disarm. The user re-arms them by hand. Daily move and Volume spike fire at most once per stock per Trading Day. News alerts fire once per news item.
- ALT-5. The Alerts page lists each Alert with its status (armed, triggered, or disarmed) and the time it last fired.
- ALT-6. Notifications are in-app only. Email and push delivery are out of scope.

### 5.12 News (phase 3)

- NEWS-1. The news sync must poll these RSS feeds every 15 minutes, all day:

  | Source | Feed |
  | --- | --- |
  | CNBC Indonesia Market | `https://www.cnbcindonesia.com/market/rss` |
  | Kontan Investasi | `https://investasi.kontan.co.id/rss` |
  | IDX Channel | `https://www.idxchannel.com/rss` |
  | Detik Finance | `https://finance.detik.com/rss` |
  | Antara Ekonomi-Bisnis | `https://www.antaranews.com/rss/ekonomi-bisnis.xml` |

- NEWS-2. Each News Item stores only the source, headline, snippet of at most 300 characters, original URL, and publish time. Full article text is never stored. The headline links to the original in a new tab.
- NEWS-3. News Items are deduplicated by URL.
- NEWS-4. Ticker tagging: tag a News Item with a stock when the headline or snippet contains the stock's ticker as a whole uppercase word, or the stock's short name. The short name is the company name without "PT", "Tbk", and "(Persero)". A stoplist of ticker codes that are also common words prevents false matches. Tags are visible on each item.
- NEWS-5. Tag a News Item as a Listing Event when its headline matches IPO, listing, delisting, or suspension keywords in English or Indonesian, for example "IPO", "listing perdana", "delisting", and "suspensi".
- NEWS-6. The News page filters by source, ticker, Watchlist stocks only, and Listing Events only.
- NEWS-7. News Items older than 90 days are deleted.

### 5.13 Calendar and listing updates (phase 2, completed in phase 4)

- CAL-1. The Calendar page lists upcoming Corporate Events by date: ex-dividend dates, earnings dates, and IDX holidays. Filters: all stocks, Watchlist only, or Portfolio holdings only.
- CAL-2. The Calendar page shows the TradingView Economic Calendar widget filtered to Indonesia for BI rate decisions, inflation, and GDP releases.
- CAL-3. A Listing Updates panel lists stocks added to the Universe in the last 30 days and the latest Listing Event news.
- CAL-4. Suspensions and UMA notices, the IPO pipeline with offering prices, index rebalancing, and rights issues are Pending Source.

### 5.14 Settings (phase 1)

- SET-1. Settings replaces the Profile page. It covers name, password, language, and (for Admins) two-factor login.

### 5.15 Admin (phase 1, extended per phase)

- ADM-1. Users: list, invite, change role, deactivate, and reactivate.
- ADM-2. Universe: add a ticker (DATA-3) and see Inactive stocks.
- ADM-3. Sync status: for each sync job, show the last run start and end, the result, rows changed, and the last error. Provide a "Run now" button per job.

## 6. Data sources

All sources are free. Each data domain sits behind its own provider interface, the way `StockDataProvider` works today, so a paid source can replace one domain without changing pages.

| Domain | Source | Refresh | Verified |
| --- | --- | --- | --- |
| Universe | `fzn0x/idx` `data/universe.csv` (MIT) | Weekly | Yes, 2026-12-15 |
| Trading holidays | `fzn0x/idx` `data/holidays.csv`, covers to the end of 2027 | Weekly | Yes, 2026-12-15 |
| Quotes | Yahoo `v7/finance/quote`, 50 symbols per request | Every 15 min in sessions | Yes, from kael |
| Daily OHLCV and dividend events | Yahoo `v8/finance/chart` with `events=div,split` | Daily 16:30 WIB | Yes, from kael |
| Ratios, ownership %, earnings and ex-dividend dates | Yahoo `v10/finance/quoteSummary` | Nightly 19:00 WIB | Yes, from kael |
| Statements | Yahoo `quoteSummary` statement modules and `ws/fundamentals-timeseries` | Nightly 19:00 WIB | Yes, from kael |
| News | RSS feeds in NEWS-1 | Every 15 min | Yes, 2026-12-15 |
| Price charts | SixScope Price Chart from stored Quotes and daily bars (CHART-1) | With the Quote and daily syncs | Not applicable |
| Technical analysis chart | TradingView Advanced Chart widget, daily interval, previous-day data | Rendered by TradingView | Yes, 2026-12-15 |
| Economic calendar | TradingView Economic Calendar widget | Rendered by TradingView | Yes, 2026-12-15 |

Source rules:

- SRC-1. The Yahoo client sends a generic browser User-Agent, uses the existing cookie and crumb flow, and waits at least 1 second between requests.
- SRC-2. Yahoo labels IDX quotes "Delayed Quote". SixScope stores Yahoo's `regularMarketTime` as the As Of time, not the time of the sync.
- SRC-3. TradingView widgets show IDX data as of the previous Trading Day's close. SixScope uses them only for the Technical analysis tab (STK-2a) and the Economic Calendar (CAL-2), never as a source of today's price. Each widget keeps TradingView's attribution link.
- SRC-4. No source may be reached by bypassing bot protection.

## 7. Data model changes

These are the entities v2 adds or changes. Column-level design is left to implementation.

| Entity | Change |
| --- | --- |
| `users` | Add `role`, `locale`, `deactivated_at` |
| `invites` | New. Email, role, token hash, inviter, expiry, accepted time |
| `stocks` | Add `industry`, `is_lq45`, `is_active`, `added_by`. Move Ratio columns into `stock_ratios`. |
| `stock_quotes` | New. Latest Quote per stock: price, open, high, low, volume, value, previous close, As Of time |
| `stock_prices` | Add open, high, low, volume |
| `intraday_points` | New. Stock or index, price, cumulative volume, As Of time. Keeps 5 Trading Days. |
| `stock_ratios` | New. Latest value of every STK-3 Ratio per stock, with As Of time |
| `ratio_snapshots` | New. One row per stock per Trading Day |
| `financial_statements` | New. Stock, statement type, period type, period end, line item, value |
| `stock_ownership` | New. Ownership percentages and institution count |
| `corporate_events` | New. Stock, type (dividend, split, earnings), date, amount |
| `trading_days` | New. Holidays and non-trading days |
| `news_items` and `news_item_stock` | New |
| `portfolios`, `transactions`, `portfolio_dividends` | New |
| `alerts` and Laravel `notifications` | New |
| `sync_runs` | New. One row per sync job run with result and error |

## 8. Non-functional requirements

- NFR-1. Page load: every page must render in under 500 ms on the dev machine with a full Universe, measured server-side.
- NFR-2. Sync duration: a full Quote sync must finish in under 2 minutes. That is about 20 requests at 1 per second.
- NFR-3. SQLite runs in WAL mode so syncs can write while pages read. The schema must not use SQLite-only features, so a later move to PostgreSQL needs no migration rewrite.
- NFR-4. New Composer or npm dependencies need the owner's approval before they are added. Parse RSS with PHP's built-in XML support. Build the heatmap without a new chart library, or ask for approval first.
- NFR-5. Every requirement ID gets at least one PHPUnit feature test. Tests never call the network.
- NFR-6. Code follows the conventions in `CLAUDE.md`, and PHP is formatted with Pint.

## 9. Design

The design keeps the SixScope name, logo, and navy backgrounds. It takes the layout and the accent color from the owner's reference design: a dark dashboard with a left sidebar, rounded cards, and a mint-teal accent.

- DES-1. Replace the blue accent tokens in `resources/css/app.css`. `--color-accent` becomes mint-teal (about `#6FE3C5`, final value chosen in phase 1 against WCAG AA contrast on `navy-950`). Text on the accent is `navy-950`.
- DES-2. `--color-positive` (green) and `--color-negative` (red) stay. They mark price moves only and must look different from the accent.
- DES-3. Every color in a view comes from a token. Raw Tailwind palette colors and hard-coded hex values are not allowed.
- DES-4. Cards use `navy-900` with a 1 px `navy-700` border and a 16 px radius. Range toggles (1D, 1W, 1M, and so on) are pill-shaped segmented buttons, with the active one filled in the accent color.
- DES-5. Chart.js charts use the token hex values, with the first or only series in the accent color.
- DES-6. Dark theme only.

## 10. Phase 0 verification spike

All results are in section 14.

| Check | Status | Outcome |
| --- | --- | --- |
| Yahoo field coverage | Done 2026-12-15 from `kael` | Section 14.1. Drives STK-3 and section 11. |
| TradingView IDX support | Done 2026-12-15 | Widgets show the previous day's close only. SixScope draws its own Price Chart (section 5.6a). |
| Yahoo intraday delay | Open | Measure from the home network during a Session: compare `regularMarketTime` with the wall clock for 10 stocks, three times, 10 minutes apart. The result sets the "delayed" label text. It also confirms that the dev machine can reach Yahoo from home. If it cannot, decide where syncs run before phase 1 ends. |

## 11. Pending Source

These fields have no free automated source. SixScope shows "N/A" with a "Pending source" tooltip where a page would show them. A later phase can fill them with a manual import or a paid API.

| Field | Why it is pending |
| --- | --- |
| IDX-IC sector and subsector | idx.co.id blocks server requests |
| IDX30 and IDX80 membership | idx.co.id blocks server requests |
| Board and listing date | idx.co.id blocks server requests |
| Holders above 5%, foreign versus domestic ownership, KSEI investor types | KSEI and IDX publish only files or blocked endpoints. Yahoo has no per-holder data for IDX. |
| Suspensions and UMA notices | IDX disclosures are not reachable from a server |
| IPO pipeline and offering prices | e-ipo.co.id blocks server requests |
| Index rebalancing | Published by IDX only |
| Rights issues and dividend payment dates | Not in Yahoo |
| Foreign flow and broker summary | Paid APIs only |
| Bank ratios (NIM, CAR, NPL, LDR) | Not in Yahoo |
| Revenue CAGR | Yahoo timeseries returns no revenue for the tested stocks |

## 12. Risks

| Risk | Effect | Mitigation |
| --- | --- | --- |
| Yahoo changes or blocks its unofficial API | Quotes and Ratios stop updating | DATA-12 keeps old data and shows sync failures. Provider interfaces allow a swap. |
| Yahoo blocks datacenter IPs | A future hosted deployment gets HTTP 429 | Host on a home network, or plan a paid provider when hosting is decided |
| `fzn0x/idx` stops updating | New listings stop arriving | Admin "add ticker" (DATA-3) |
| The dev machine's network gets HTTP 429 from Yahoo | No syncs in dev | Verified on 2026-12-15 from a network away from home. Repeat from home (section 10). If home is blocked too, run syncs on `kael`. |
| Ticker tagging false positives | Wrong news on a stock page | Stoplist and short-name matching (NEWS-4) |

## 13. Acceptance criteria

### 13.1 Phase 1

- A fresh database plus `users:create-admin` gives a working Admin login. `/register` returns 404.
- An invited Member can accept an Invite, log in, and use every page. An expired or used Invite is rejected.
- The new layout matches section 5.1 and section 9 on every page, in both languages.
- Switching language changes every UI string and every number format in I18N-3.
- The Universe holds at least 950 stocks, and the Screener pages through them.
- During a session, Quotes refresh every 15 minutes, and each price shows its As Of time.
- The BBCA Price Chart 1D range shows today's Intraday Points, and its last point matches the price in the page header.
- No class, config entry, or seeder references the demo provider.

### 13.2 Phase 2

- For BBCA, TLKM, and GOTO, the Stock page shows every STK-3 Ratio Yahoo provides and "N/A" for the rest.
- The Valuation tab shows Peer Group medians, percentiles, and history bands.
- The Screener filters and sorts on every STK-3 Ratio.
- The Overview "Upcoming" card lists ex-dividend dates, earnings dates, and holidays in the next 7 days.

### 13.3 Phase 3

- News from all five feeds appears within 15 minutes of publication, deduplicated and tagged.
- The BBCA Stock page News tab shows only items tagged BBCA.

### 13.4 Phase 4

- Portfolio totals match a hand calculation for a test case with two buys, one partial sell, fees, and one dividend.
- Each Alert type fires under its condition and creates a Notification, and the bell count updates.
- The Markets heatmap shows every active stock grouped by sector.

## 14. Appendix: verification evidence

### 14.1 Yahoo coverage from kael, 2026-12-15

Tested tickers: BBCA, BBRI, BMRI, TLKM, ASII, GOTO, ADRO, UNVR, ANTM, and BREN, plus the indices `^JKSE` and `^JKLQ45`. About 33 requests were made, with no HTTP 429.

- Fields present for 10 of 10: market cap, trailing P/E, PBV, book value, trailing EPS, P/S, ROE, ROA, gross, operating, and profit margins, payout ratio, dividend yield, trailing dividend rate, shares outstanding, float shares, insider %, institutional %, beta, 52-week high and low, average volume, revenue growth, total revenue, net income, total debt, total cash, sector, and industry.
- Earnings growth: 9 of 10. It is missing for GOTO, a loss-maker.
- DER, current ratio, and EV/EBITDA: 7 of 10. They are missing for the three banks.
- `majorHoldersBreakdown`: 10 of 10. `institutionOwnership` lists at most 1 holder. `insiderHolders` is empty.
- `calendarEvents`: the next earnings date and the ex-dividend date are each present for 9 of 10. The dividend payment date is missing for all.
- Statement modules: 4 quarters for 9 of 10, and none for BREN.
- Fundamentals timeseries: net income for 4 years and 5 quarters. Assets and equity for 5 quarters. Revenue is empty.
- Chart: 5 years of daily OHLCV with dividend events. 5m and 15m intraday bars work.
- Batching: `v7/finance/quote` returned 50 of 50 symbols in one call. `v8/finance/spark` allows at most 20.

### 14.2 Phase 0 results

**TradingView widgets, 2026-12-15, about 13:35 WIB (IDX Session II open).** Tested in a browser with `IDX:COMPOSITE`, `IDX:LQ45`, `IDX:BBCA`, `IDX:TLKM`, and `IDX:GOTO`.

| Widget | Result |
| --- | --- |
| Ticker Tape | Renders. Every IDX price carries an "E" (End of Day) marker. |
| Advanced Chart | Renders only with daily, weekly, or monthly intervals and labels the data "End-of-day data". A 5-minute interval shows "Only D, W, M intervals are available for this symbol". |
| Mini Chart | Renders with a 12-month range. A 1-day range shows "Unsupported interval". |
| Symbol Overview | Renders IHSG and LQ45 with 1Y, 5Y, and All ranges, marked End of Day. |
| Symbol Info | Renders. It showed BBCA "as of Dec 14, 17:21 GMT+7" during the Dec 15 session, so it shows the previous day's close. Its dividend yield read 0.00%, which is wrong for BBCA. |
| Economic Calendar (Indonesia) | Renders BI rate decisions, money supply, inflation, and export releases. |

Conclusion: during a session, TradingView widgets show the previous Trading Day's close for IDX. They have no intraday IDX data. SixScope's 15-minute Yahoo Quotes are fresher than any widget.

**Yahoo intraday delay: not measured.** On 2026-12-15 at 13:30 WIB, the dev Mac's network got HTTP 429 from every Yahoo endpoint, with or without the shell sandbox, and `kael` was unreachable over SSH. The same endpoints worked from `kael` at 12:52 WIB the same day. Repeat this check from the home network during a session.
