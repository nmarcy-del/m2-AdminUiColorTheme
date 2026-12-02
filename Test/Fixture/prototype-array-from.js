// Test-only reproduction of Magento 2.4.6 Prototype.js Array.from override.
// Upstream: lib/web/prototype/prototype.js ($A and Array.from assignment).
function $A(iterable) {
    if (!iterable) return [];
    if ('toArray' in Object(iterable)) return iterable.toArray();
    var length = iterable.length || 0, results = new Array(length);
    while (length--) results[length] = iterable[length];
    return results;
}
Array.from = $A;
