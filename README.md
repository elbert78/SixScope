# SixScope

A web-based stock screener for the Indonesia Stock Exchange (IDX), built with Laravel, Livewire and Tailwind CSS.

- [Getting Started](#getting-started)
- [Implementation Decisions](#implementation-decisions)
- [Software Technical Documentation](#sixscope--software-technical-documentation)

Domain vocabulary lives in [GLOSSARY.md](GLOSSARY.md).

> **SixScope v2 is specified in [docs/PRD.md](docs/PRD.md).** That PRD supersedes the Software Technical Documentation below (sections 1–7). The sections below describe v1 and will be updated as each v2 phase ships.

## Getting Started

```sh
composer run setup          # install deps, create .env, key, migrate, build assets
php artisan db:seed         # seed the LQ45 universe with demo data + a demo user
composer run dev            # serve the app, queue, logs and Vite
```

Demo login: `demo@sixscope.test` / `password`.

### Market data

SixScope never calls a data provider while serving a page. All pages read from the local database, and sync commands refresh it. Yahoo Finance (unofficial, keyless) is the only price provider; the Universe and the holiday calendar come from the `fzn0x/idx` CSV files. Each data domain sits behind its own interface in `app/Services/StockData`, bound in `AppServiceProvider`.

```sh
php artisan universe:sync       # Universe (fzn0x/idx universe.csv) + LQ45 flags from config/universe.php
php artisan calendar:sync       # IDX holidays (fzn0x/idx holidays.csv)
php artisan quotes:sync         # batched Quotes + one Intraday Point per stock and index
php artisan prices:sync-daily   # daily OHLCV, dividend/split events, 5-year backfill, Intraday Point pruning
```

Schedule (Asia/Jakarta): `universe:sync` and `calendar:sync` Sundays 06:00; `quotes:sync` every 15 minutes 09:00 to 16:15 on Trading Days; `prices:sync-daily` 16:30 on Trading Days. `composer run dev` also runs the scheduler. Every run writes a `sync_runs` row; on HTTP 429, 5xx or a network error the sync keeps the previous data, retries after 1, 5 and 15 minutes, then gives up until the next run.

LQ45 membership lives in `config/universe.php`. Edit it by hand after each review.

### Tests

```sh
composer test
```

## Implementation Decisions

These decisions refine the specification below.

| Topic | Decision |
| --- | --- |
| Market | IDX stocks only. The Universe is the LQ45 constituents (config file, revised quarterly). |
| Stack | Laravel 13, Livewire, Alpine, Tailwind CSS 4, SQLite by default. |
| Data | Local copy refreshed by the sync commands above; one provider interface per data domain, Yahoo as the price provider. |
| Currency | Rupiah. Prices are shown as `Rp 9,875`; market cap as `Rp 1,234.5T` / `Rp 850.2B`. The market-cap filter takes trillions of rupiah. |
| Indicators | See [GLOSSARY.md](GLOSSARY.md). Revenue Growth is year-over-year for the latest quarter. A Missing value is shown as "N/A" and fails any active filter on that Indicator. |
| Market overview | IHSG (plus LQ45 when the provider has it), the top 5 gainers and losers, and the 6 largest stocks as Featured Stocks. |
| Comparison | 2–5 stocks; open to guests; state lives in the URL (`/compare?symbols=BBCA,BBRI`). |
| Watchlist | One per user; a stock appears at most once. A guest who clicks "Add to Watchlist" logs in and the stock is then added. |
| Saved Screens | Logged-in users can name and reuse filter sets in the screener (spec objective 1.3.5). |
| Auth | Laravel Fortify: login, registration, password reset (mail goes to the log by default), no email verification, minimum password length 8. Profile page for name/password changes. |
| Charts | Chart.js line chart, ranges 1M / 3M / 6M / 1Y / 5Y, defaulting to 1Y. Ranges with no data are disabled. |
| Language | English UI; strings go through Laravel translation files. |

---

# SixScope – Software Technical Documentation

## 1. Project Overview

### 1.1 Purpose

SixScope is a web-based stock screening platform. The system helps users find, analyze, and compare stocks based on financial criteria.

The system provides stock market data in one interface. Users can search for companies, apply financial filters, view stock information, and save stocks to a personal watchlist.

The main objective is to simplify stock research. The system aims to help users access financial information and make informed investment decisions.

### 1.2 Target Users

The system supports the following user groups:

- Beginner investors who need simple stock research tools.
- Individual investors who want to find stocks based on financial criteria.
- Finance students who need access to company and stock information.

### 1.3 System Objectives

The system has the following objectives:

1. Provide a simple interface for stock research.
2. Allow users to filter stocks by financial indicators.
3. Display company information and stock performance.
4. Allow users to compare multiple stocks.
5. Allow registered users to save stocks and screening preferences.

---

## 2. Website Pages and Functional Requirements

### 2.1 Home Page

**Purpose**

The Home Page provides the main entry point to SixScope. It gives users access to the main website features.

**Page Components**

- Navigation bar.
- Website logo.
- Stock search field.
- Market overview.
- Featured stock information.
- Navigation links to other pages.

**Functional Requirements**

- The system shall display the Home Page when a user opens the website.
- The system shall display the main navigation menu.
- The system shall provide access to the Stock Screener.
- The system shall provide access to the Watchlist.
- The system shall allow users to search for stocks.
- The system shall display available market information.

### 2.2 Stock Screener Page

**Purpose**

The Stock Screener Page allows users to find stocks based on selected financial criteria.

**Page Components**

- Stock search field.
- Financial filter panel.
- Stock results table.
- Sorting controls.
- Filter reset button.

**Functional Requirements**

- The system shall display a list of available stocks.
- The system shall allow users to filter stocks by market capitalization.
- The system shall allow users to filter stocks by P/E ratio.
- The system shall allow users to filter stocks by dividend yield.
- The system shall allow users to filter stocks by revenue growth.
- The system shall allow users to apply multiple filters.
- The system shall update the stock results based on the selected filters.
- The system shall allow users to sort the results by available financial indicators.
- The system shall allow users to clear all active filters.

### 2.3 Stock Details Page

**Purpose**

The Stock Details Page displays financial and market information for a selected company.

**Page Components**

- Company name and stock ticker.
- Company description.
- Current stock price.
- Market capitalization.
- Financial ratios.
- Historical price chart.
- Add to Watchlist button.

**Functional Requirements**

- The system shall display the selected company's information.
- The system shall display the stock ticker symbol.
- The system shall display the latest available stock price.
- The system shall display the company's financial indicators.
- The system shall display historical stock price data.
- The system shall allow users to view historical price movements.
- The system shall allow users to add the selected stock to their Watchlist.

### 2.4 Stock Comparison Page

**Purpose**

The Stock Comparison Page allows users to compare multiple companies.

**Page Components**

- Stock selection field.
- Company comparison table.
- Financial indicator list.
- Stock performance charts.

**Functional Requirements**

- The system shall allow users to select multiple stocks for comparison.
- The system shall display the selected stocks in one comparison view.
- The system shall display the stock price of each company.
- The system shall display the market capitalization of each company.
- The system shall display the P/E ratio of each company.
- The system shall display the dividend yield of each company.
- The system shall display the revenue growth of each company.
- The system shall present the selected financial indicators in a consistent format.
- The system shall allow users to remove a stock from the comparison list.

### 2.5 Watchlist Page

**Purpose**

The Watchlist Page allows registered users to save and monitor their preferred stocks.

**Page Components**

- Saved stock list.
- Stock ticker symbols.
- Current stock prices.
- Price changes.
- Remove stock button.
- Stock Details links.

**Functional Requirements**

- The system shall allow registered users to add stocks to their Watchlist.
- The system shall save the user's Watchlist.
- The system shall display all saved stocks.
- The system shall display the latest available stock prices.
- The system shall allow users to remove stocks from their Watchlist.
- The system shall allow users to open the Stock Details Page from the Watchlist.
- The system shall load the user's saved Watchlist after login.

### 2.6 Login Page

**Purpose**

The Login Page allows registered users to access their accounts.

**Page Components**

- Email field.
- Password field.
- Login button.
- Registration link.
- Password recovery link.

**Functional Requirements**

- The system shall allow users to enter their email address.
- The system shall allow users to enter their password.
- The system shall validate the submitted login information.
- The system shall allow users to access their accounts after successful authentication.
- The system shall display an error message when the login information is invalid.
- The system shall provide a link to the Registration Page.

### 2.7 Registration Page

**Purpose**

The Registration Page allows new users to create an account.

**Page Components**

- Full name field.
- Email field.
- Password field.
- Confirm password field.
- Register button.
- Login link.

**Functional Requirements**

- The system shall allow new users to enter their personal information.
- The system shall validate the submitted information.
- The system shall check if the email address is already registered.
- The system shall verify that the password meets the system requirements.
- The system shall verify that both password fields match.
- The system shall create a new account after successful validation.
- The system shall display an error message when registration fails.

---

## 3. Main Feature Specifications

### 3.1 Stock Filtering

**Description**

Stock Filtering allows users to find stocks based on financial indicators.

**Input**

- Minimum and maximum market capitalization.
- Minimum and maximum P/E ratio.
- Minimum and maximum dividend yield.
- Minimum and maximum revenue growth.

**Process**

1. The user selects the required financial filters.
2. The user submits the selected filters.
3. The system processes the filter values.
4. The system finds stocks that match all active filters.
5. The system displays the matching stocks.

**Output**

The system displays a list of stocks that match the selected criteria.

### 3.2 Stock Search

**Description**

Stock Search allows users to find a specific company.

**Input**

- Company name.
- Stock ticker symbol.

**Process**

1. The user enters a company name or ticker symbol.
2. The system receives the search query.
3. The system searches the available stock data.
4. The system displays matching results.

**Output**

The system displays a list of matching companies.

### 3.3 Stock Comparison

**Description**

Stock Comparison allows users to review the financial performance of multiple companies.

**Process**

1. The user selects the stocks for comparison.
2. The system retrieves the available financial data.
3. The system organizes the data by financial indicator.
4. The system displays the comparison results.

**Output**

The system displays a comparison table with the selected companies and their financial indicators.

### 3.4 Stock Details

**Description**

Stock Details provides detailed information about a selected company.

**Displayed Information**

- Company name.
- Stock ticker symbol.
- Stock price.
- Market capitalization.
- P/E ratio.
- Dividend yield.
- Revenue growth.
- Historical stock prices.

**System Behavior**

The system shall retrieve the available company information. The system shall display the information in separate sections. The system shall display historical stock prices in a chart.

### 3.5 Personal Watchlist

**Description**

The Watchlist allows registered users to save stocks for future reference.

**Process**

1. The user selects a stock.
2. The user selects the Add to Watchlist button.
3. The system checks the user's authentication status.
4. The system saves the selected stock to the user's account.
5. The system displays the updated Watchlist.

**Output**

The system displays the saved stocks in the user's Watchlist.

### 3.6 Interactive Charts

**Description**

Interactive Charts display historical stock price movements.

**Functional Requirements**

- The system shall display stock prices in a line chart.
- The system shall allow users to select an available time range.
- The system shall update the chart when the user changes the time range.
- The system shall display the corresponding stock price and date when the user selects a chart point.
- The system shall display a suitable message when historical data is not available.

### 3.7 User Authentication

**Description**

User Authentication controls access to personal user features.

**Functional Requirements**

- The system shall allow users to register an account.
- The system shall allow registered users to log in.
- The system shall validate user credentials.
- The system shall maintain the user's authenticated session.
- The system shall allow authenticated users to access their Watchlist.
- The system shall allow users to log out.
- The system shall prevent unauthorized users from accessing protected account data.

---

## 4. User Interface Design

### 4.1 Design Concept

SixScope shall use a modern financial dashboard design.

The interface shall use a consistent layout across all pages. The design shall support simple navigation and clear data presentation.

### 4.2 Color Scheme

The proposed color scheme includes:

- Dark navy for the main background.
- White for primary text.
- Green for positive stock movements.
- Red for negative stock movements.
- Gray for secondary information.

### 4.3 Navigation

The navigation bar shall provide access to the main website pages.

The navigation menu shall include:

- Home.
- Stock Screener.
- Stock Comparison.
- Watchlist.
- Login or User Profile.

### 4.4 Responsive Design

The website shall support desktop, tablet, and mobile screen sizes.

The system shall adjust the page layout based on the screen size. The system shall keep the main functions accessible on supported devices.

---

## 5. System Validation and Error Handling

The system shall validate user input before processing requests.

The system shall display clear error messages when an operation fails.

The system shall handle the following conditions:

- No matching stocks found.
- Invalid search query.
- Missing financial data.
- Invalid login information.
- Duplicate email registration.
- Failed Watchlist operation.
- Unavailable stock market data.
- Network connection failure.

The system shall not display unavailable financial data as valid values. The system shall display an appropriate message when data is missing or unavailable.

---

## 6. Scope and Limitations

### 6.1 Project Scope

The project includes the following functions:

- Stock search.
- Stock filtering.
- Stock comparison.
- Company information.
- Historical stock charts.
- Personal Watchlist.
- User registration and login.

### 6.2 Project Limitations

- The system depends on an external financial data provider.
- The accuracy of stock information depends on the data provider.
- Stock prices may have a delay based on the data provider.
- The system provides financial information for research purposes.
- The system does not execute stock transactions.
- The system does not provide guaranteed investment returns.

---

## 7. Conclusion

SixScope provides a centralized platform for stock research. The system combines stock search, filtering, comparison, financial information, and Watchlist functions.

The platform aims to reduce the time required to research stocks. It also provides a simple interface for users who want to understand financial data.

SixScope supports investment research. It does not replace independent financial analysis or professional financial advice.
