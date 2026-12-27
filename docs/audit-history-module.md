# Audit History

- Audit history is searchable by actor name, action, and entity type, with exact entity filtering and bounded pagination.
- The query returns only event metadata needed for review: timestamp, actor, action, entity type, and entity ID.
- Raw IP addresses, user-agent strings, session values, and arbitrary metadata blobs are excluded from the listing.
- Search values are bounded and bound as SQL parameters; page size is fixed at 50 records.
