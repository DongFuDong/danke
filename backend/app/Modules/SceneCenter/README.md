# SceneCenter Module

SceneCenter is the orchestration layer for room automation and manual control.

It owns:

- scene templates and trigger mappings
- role-based scene control policies
- target selector based device orchestration
- scene execution logs and compensation task skeletons

It does not:

- call protocol adapters directly
- update device state projections directly
- move room/order state itself

Scene execution must flow through `SceneExecutor -> SceneDeviceCommandBusInterface -> DeviceCommandApplicationService`.
