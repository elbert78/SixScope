# StockScope Glossary

**Stock**
A company listed on the Indonesia Stock Exchange (IDX), identified by its Ticker. The set of Stocks StockScope knows about is the Universe.

**Ticker**
The IDX trading code of a Stock (e.g. `BBCA`, `TLKM`).

**Universe**
The fixed set of Stocks StockScope tracks: the LQ45 index constituents, revised by hand each quarter. Screening, search and comparison only ever see Stocks in the Universe.

**Indicator**
One of the four financial measures a Stock can be screened, sorted and compared on: Market Cap, P/E Ratio, Dividend Yield, Revenue Growth.

**Market Cap**
Share price × shares outstanding, in rupiah.

**P/E Ratio**
Share price divided by trailing-twelve-month earnings per share. When earnings are zero or negative, the P/E Ratio is Missing (never negative).

**Dividend Yield**
Trailing annual dividends per share as a percentage of the share price. A Stock that pays no dividend has a Dividend Yield of 0%, not Missing.

**Revenue Growth**
Change in revenue for the most recent reported quarter versus the same quarter one year earlier, as a percentage.

**Missing**
An Indicator value the data source does not provide. A Missing value is shown as "N/A", is never treated as zero, and fails any active Filter on that Indicator.

**Filter**
A minimum and/or maximum bound on one Indicator. A Stock matches a set of Filters only if it satisfies every active one.

**Screen**
A set of Filters plus a sort order, applied to the Universe to produce matching Stocks.

**Saved Screen**
A Screen a registered user has named and stored to reuse later.

**Comparison**
A side-by-side view of 2–5 Stocks across all Indicators. A Comparison is not stored; it exists only as a shareable link.

**Watchlist**
The single, per-user list of Stocks a registered user follows. A Stock appears on a Watchlist at most once.

**Price Change**
The difference between the latest price and the previous trading day's closing price, in rupiah and as a percentage.

**Market Overview**
The Home Page summary of the market: IHSG (and LQ45 when available) index levels, the day's top gainers and losers within the Universe, and the Featured Stocks.

**Featured Stocks**
The six largest Stocks in the Universe by Market Cap.

**Data Date**
The trading day the stored prices and Indicators reflect. Data is refreshed once per trading day after market close; it is never intraday.
