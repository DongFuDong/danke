# Booking API Contract

## Scope

These routes are the current user-side reservation skeleton entry points wired by C32.

Base prefix:

- `/api/user`

## Reservation Routes

- `GET /reservations`
  - reservation list
  - handled by `ReservationController@index`
- `POST /reservations`
  - create reservation
  - handled by `ReservationController@store`
- `GET /reservations/{reservationNo}`
  - reservation detail
  - handled by `ReservationController@show`
- `POST /reservations/{reservationNo}/cancel`
  - cancel reservation
  - handled by `ReservationController@cancel`
- `POST /reservations/{reservationNo}/start`
  - start reservation / transfer to order boundary
  - handled by `ReservationStartController@store`
- `POST /reservations/{reservationNo}/renew-previews`
  - renewal preview
  - handled by `ReservationRenewController@preview`
- `POST /reservations/{reservationNo}/renewals`
  - create renewal
  - handled by `ReservationRenewController@store`
- `POST /reservations/{reservationNo}/reschedule-previews`
  - reschedule preview
  - handled by `ReservationRescheduleController@preview`
- `POST /reservations/{reservationNo}/reschedules`
  - confirm reschedule
  - handled by `ReservationRescheduleController@store`
- `GET /reservations/{reservationNo}/share-visitors`
  - list share visitors
  - handled by `ReservationShareController@index`
- `POST /reservations/{reservationNo}/share-links`
  - create share link
  - handled by `ReservationShareController@store`
- `DELETE /reservations/{reservationNo}/share-visitors/{visitorId}`
  - revoke share visitor
  - handled by `ReservationShareController@destroy`

## Slot Query Route

- `GET /rooms/{roomId}/reservation-slots`
  - room reservation slot query
  - handled by `ReservationSlotController@index`

## Contract Intent

This is still a skeleton contract, but the route layout already makes the intended boundaries clear:

- list/detail stay in query service
- create/cancel/start stay in `BookingCenter`
- renew/reschedule/share have dedicated controllers and services
- room slot queries are isolated from pricing and payment logic
