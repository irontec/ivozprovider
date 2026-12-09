# IvozProvider

Multitenant VoIP platform administered through four levels, each with its own portal.

## Language

### Levels

**Platform**:
The top level, which manages the whole installation and its Brands. Has its own portal.
_Avoid_: God, global, operator

**Brand**:
An operator hosted on the Platform, with its own Clients, carriers and rating.

**Client**:
A customer of a Brand. Its type is one of vPBX, Residential, Retail or Wholesale.
_Avoid_: Company

**User**:
A person inside a vPBX Client, with their own extension and portal.

### White label

**Product name**:
The name under which a web portal presents the service. "Ivoz Provider" unless the web portal defines another one.
