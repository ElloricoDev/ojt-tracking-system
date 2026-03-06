export function useGeolocation() {
  const getCurrentCoordinates = async () => {
    if (!navigator.geolocation) {
      return {}
    }

    return new Promise((resolve) => {
      navigator.geolocation.getCurrentPosition(
        (position) => {
          resolve({
            location_lat: position.coords.latitude,
            location_lng: position.coords.longitude,
          })
        },
        () => resolve({}),
        { enableHighAccuracy: true, timeout: 5000 },
      )
    })
  }

  return { getCurrentCoordinates }
}
