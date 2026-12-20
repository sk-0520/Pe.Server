import type { ClientSize } from "../hooks/useClientSize";

const minWidthPc = 768;

export const mediaSet = {
	phone: `(max-width: ${minWidthPc - 1}px)`,
	computer: `(min-width: ${minWidthPc}px)`,
} as const;

export function isMobile(size: ClientSize): boolean {
	return size.width < minWidthPc;
}

export function isPc(size: ClientSize): boolean {
	return size.width >= minWidthPc;
}
