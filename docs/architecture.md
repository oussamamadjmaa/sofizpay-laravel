# Architecture

`SofizPay` is the container-bound entry point. It creates endpoint objects for CIB transactions, EPay bill lookups, and service operations.

```text
SofizPay facade / container binding
              |
              +-- CIBTransaction -- MakeCIBTransactionDTO -- typed CIB responses
              |
              +-- EPay -- provider-specific request arrays -- raw JSON arrays
              |
              +-- ServiceOperation -- operation DTOs -- typed operation responses
                                      |
                                      +-- HttpClient -- Laravel HTTP client
```

DTOs convert their public values into API request arrays through `toArray()`. Response objects convert API arrays through `fromArray()` and expose typed public properties. `HttpClient` centralizes HTTP error conversion into `SofizPayRequestException`.

EPay's provider-specific methods accept request arrays and return decoded JSON
arrays unchanged. This keeps provider-specific request and response fields,
including Idoom's distinct response shape, unmodified.
