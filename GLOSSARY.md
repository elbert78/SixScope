# SixScope Glossary

These definitions match [docs/PRD.md](docs/PRD.md). When code, UI, or docs use one of these terms, it has exactly this meaning.

## Market

**Stock**
A company listed on the Indonesia Stock Exchange (IDX), identified by its Ticker.

**Ticker**
The IDX trading code of a Stock, such as `BBCA` or `TLKM`. Yahoo uses the Ticker with the suffix `.JK`. TradingView uses the prefix `IDX:`.

**Universe**
Every Stock SixScope tracks: the issuers in the `fzn0x/idx` universe list plus every Ticker an Admin adds. Screening, search, and comparison only see Stocks in the Universe.

**Inactive**
A Stock that has dropped out of the universe source. SixScope keeps it and its history but leaves it out of Screens, Breadth, and the heatmap.

**LQ45 Member**
A Stock in the hand-maintained LQ45 list in config. LQ45 membership is a Filter and a badge. It no longer defines the Universe.

**Sector** and **Industry**
The classification Yahoo gives a Stock. IDX-IC classification is Pending Source.

**Trading Day**
A weekday that is not an IDX holiday and on which IDX traded.

**Session**
The hours of a Trading Day when IDX matches orders. Monday to Thursday: 09:00–12:00 and 13:30–15:50 WIB. Friday: 09:00–11:30 and 14:00–15:50 WIB.

## Prices

**Quote**
The latest known price data of a Stock: last price, open, high, low, volume, traded value, and previous close, with its As Of time.

**Intraday Point**
One stored Quote price and cumulative volume for a Stock or index, taken at each 15-minute Quote sync. Intraday Points draw the 1D and 1W ranges of the Price Chart and are kept for 5 Trading Days.

**Price Chart**
SixScope's own Chart.js price chart, drawn from Intraday Points and daily closes. TradingView widgets are not used for today's prices, because they show IDX data only as of the previous Trading Day's close.

**As Of**
The time the data provider says a value was true, in WIB. Every price and Ratio is shown with its As Of time. SixScope data is delayed and is never called live or real-time.

**Price Change**
The difference between the last price and the previous Trading Day's close, in rupiah and as a percentage.

**Breadth**
The counts of Advancers (Price Change above zero), Decliners (below zero), and Unchanged Stocks in the Universe.

## Ratios

**Ratio**
A financial measure of a Stock that SixScope stores, shows, screens, and compares. The full list is in PRD requirement STK-3. Ratios replace the four v1 "Indicators".

**Market Cap**
Share price × shares outstanding, in rupiah.

**P/E Ratio**
Share price divided by trailing-twelve-month earnings per share. When earnings are zero or negative, the P/E Ratio is Missing, never negative.

**PBV**
Share price divided by book value per share.

**Earnings Yield**
Trailing-twelve-month earnings per share divided by share price, as a percentage. It is the inverse of the P/E Ratio.

**Dividend Yield**
Trailing annual dividends per share as a percentage of the share price. A Stock that pays no dividend has a Dividend Yield of 0%, not Missing.

**Revenue Growth**
Revenue for the latest reported quarter versus the same quarter one year earlier, as a percentage.

**Earnings Growth**
Net income for the latest reported quarter versus the same quarter one year earlier, as a percentage.

**Peer Group**
The Stocks a Ratio is compared against: Stocks in the same Industry, or in the same Sector when the Industry has fewer than 5 Stocks. Inactive Stocks and Missing values are left out.

**Ratio Snapshot**
The value of every Ratio of a Stock, stored once per Trading Day. Ratio Snapshots build each Stock's valuation history.

**Missing**
A value the data provider does not supply. A Missing value is shown as "N/A", is never treated as zero, and fails any active Filter on it.

**Pending Source**
A field SixScope has no free automated source for, such as holders above 5% or suspensions. It is shown as "N/A" with a "Pending source" note. The full list is in PRD section 11.

## Events and news

**Corporate Event**
A dated event of one Stock from the data provider: a dividend (ex-date and amount), a stock split, or an earnings release date.

**News Item**
One headline from an RSS feed: source, headline, snippet, original URL, and publish time. Full article text is never stored.

**Listing Event**
A News Item whose headline matches IPO, listing, delisting, or suspension keywords.

## Analysis tools

**Filter**
A minimum and/or maximum bound on one Ratio, or a match on Sector, Industry, or LQ45 membership. A Stock matches a set of Filters only if it satisfies every active one.

**Screen**
A set of Filters plus a sort order and columns, applied to the Universe.

**Saved Screen**
A Screen a user has named and stored to reuse later.

**Comparison**
A side-by-side view of 2–5 Stocks across all Ratios. A Comparison is not stored. It exists only as a link.

**Watchlist**
The single, per-user list of Stocks a user follows. A Stock appears on a Watchlist at most once.

## Portfolio

**Portfolio**
A named set of Transactions owned by one user, with its own buy and sell fee rates and dividend tax rate. A user can own several.

**Transaction**
A buy or a sell of one Stock in a Portfolio: date, Lots, price per share, and fee.

**Lot**
The IDX trading unit: 100 shares.

**Average Cost**
The cost per share of a holding under the average-cost method. A buy recalculates it, and a sell leaves it unchanged.

**Expected Dividend**
A dividend SixScope records for a Portfolio holding on the ex-date, for the shares held at the close of the day before. It is Expected because the payment date is Pending Source.

## Alerts and access

**Alert**
A user's condition on one Stock that SixScope checks after each sync, such as "price above Rp 10,000". The types are listed in PRD requirement ALT-1.

**Notification**
The in-app message a triggered Alert creates. It appears under the bell in the top bar.

**Admin**
A user who can manage users, the Universe, and syncs, in addition to everything a Member can do.

**Member**
A user who can use every page but cannot manage users, the Universe, or syncs.

**Invite**
A single-use link that lets one email address create an account with a given role. It expires after 7 days.

## Retired terms

These v1 terms no longer apply: **Indicator** (now Ratio), **Data Date** (now As Of), **Featured Stocks** (removed from the Overview), and **Market Overview** (now the Overview page).
