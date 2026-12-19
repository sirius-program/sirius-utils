# Migrate from Sirius Helpers

The Composer conflict with `sirius-program/sirius-helpers` prevents duplicate global functions. Keep a separate legacy application and restorable backup. Inventory call sites and fixtures before changing dependencies. Confirm migration authorization before modifying stored data.

1. Verify representative legacy data with the original application, keys and decoder. Work in a controlled environment. Never log secrets.
2. Decode legacy URLs with their original mapping and encode new data with `urlSafe()`. Migrate encrypted fields using the old decoder and the new authenticated format. Test round trips before switching traffic.
3. Assign the returned wrapper on every transformation. Use `toString()` for native text, `toStr()` for Laravel Stringable, `toArr()` for PHP arrays and `toDecimal()` for exact money. Check whether `toNumber()` precision is acceptable.
4. Compare stored values, exception handling, JSON keys and phone regions in application tests. Retain rollback data until the migration is verified.

Check the 2.0.0 breaking changes in the package changelog. Replace `get()` with `value()`, `of()` with a new helper call and `isPartOfPhoneNumber()` with `isPhoneNumberFragment()`. Test Sunday key `7`, empty key lists that retain all entries and `fromCent()` results as decimal strings. Replace `getCountryDetail()` with `getCountry()` and update HTTP fakes and consumers to use the nested v5 record.
