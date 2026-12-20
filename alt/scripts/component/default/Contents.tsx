import { Box } from "@mui/material";
import type { ReactNode } from "react";
import type { JSX } from "react/jsx-runtime";

export interface ContentsProps {
	readonly children?: ReactNode;
	readonly isMobile: boolean;
}

export function Contents(props: ContentsProps): JSX.Element {
	const { children, isMobile } = props;
	return (
		<Box
			component="section"
			sx={{
				flexGrow: 1,
				marginTop: isMobile ? 0 : "120px",
				marginBottom: "30px",
				padding: isMobile ? "16px 32px 48px" : "16px 64px 48px",
				boxSizing: "border-box",
			}}
		>
			{children}
		</Box>
	);
}
