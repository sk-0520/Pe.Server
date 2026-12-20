import { JSX } from "react/jsx-runtime";
import { Box } from "@mui/material";
import React from "react";

export interface ContentsProps {
	readonly children?: React.ReactNode;
}

export function Contents(props: ContentsProps): JSX.Element {
	const { children } = props;
	return (
		<Box>
			{children}
		</Box>
	);
}
