# Select and iterate keys

`sortKeysBy` selects only listed keys and keeps their first requested order. Missing and repeated keys are ignored. Numeric keys and null entries survive. The alias `sortKeyByListOf` behaves identically. An empty list keeps every current entry, so handle an empty permission list separately before exposing data.

```php
// Inside an action after authorizing the request
$row = sArray(['id' => 7, 4 => null, 'private' => true]);
$public = $row->sortKeysBy([4, 'id']);
$public->toArr(); // [4 => null, 'id' => 7]
$public->collect()->keys()->all(); // [4, 'id']
isset($public[4]); // true
count($public); // 2
$public->toString(); // {"4":null,"id":7}
```

`isset` checks key presence on this wrapper. Missing keys return null. Writes and unset throw LogicException. Use `map` to return a new array. Nested objects retain their references. Sparse keys produce a JSON object. Use `array_values` on exported data only when a list is intended.

```php
foreach ($public as $key => $value) {
    // Handle null values explicitly.
}
$cursor = $public->getIterator();
while ($cursor->valid()) {
    $key = $cursor->key();
    $value = $cursor->current();
    $cursor->next();
}
```

## Installed API

<!-- api:start -->

~~~text
SiriusArray->collect(): Illuminate\Support\Collection
SiriusArray->count(): int
SiriusArray->getIterator(): Generator
SiriusArray->jsonSerialize(): array
SiriusArray->offsetExists(mixed $offset): bool
SiriusArray->offsetGet(mixed $offset): mixed
SiriusArray->offsetSet(mixed $offset, mixed $value): never
SiriusArray->offsetUnset(mixed $offset): never
SiriusArray->sortKeyByListOf(array $listOfKeys = []): self
SiriusArray->sortKeysBy(array $listOfKeys = []): self
SiriusArray->toArr(): array
~~~

<!-- api:end -->
