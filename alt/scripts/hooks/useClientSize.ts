import { useEffect, useState } from "react";

export interface ClientSize {
	readonly width: number;
	readonly height: number;
}

export function useClientSize(): ClientSize {
	const [clientSize, setClientSize] = useState<ClientSize>(() => ({
		width: 1024,
		height: 800,
	}));

	useEffect(() => {
		const resize = (): void => {
			setClientSize({
				width: window.innerWidth,
				height: window.innerHeight,
			});
		};

		window.addEventListener("resize", resize);
		return () => window.removeEventListener("resize", resize);
	}, []);

	return clientSize;
}
